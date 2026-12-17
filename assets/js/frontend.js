(function () {
  "use strict";

  const config = window.amcFrontend || {};
  const instances = document.querySelectorAll("[data-calculator]");

  if (!instances.length) {
    return;
  }

  const monthNames = config.months || {};
  const defaultCurrency = config.currency || {
    symbol: "$",
    position: "before",
    decimals: 2,
    thousands: ",",
  };

  const operators = {
    "+": { precedence: 1, fn: (a, b) => a + b },
    "-": { precedence: 1, fn: (a, b) => a - b },
    "*": { precedence: 2, fn: (a, b) => a * b },
    "/": {
      precedence: 2,
      fn: (a, b) => {
        if (b === 0) {
          throw new Error("Division by zero");
        }
        return a / b;
      },
    },
  };

  function clampNumber(value) {
    const numericValue = Number(value);
    if (!Number.isFinite(numericValue)) {
      return 0;
    }
    return Math.max(0, numericValue);
  }

  function roundMoney(value) {
    return Math.round((Number(value) + Number.EPSILON) * 100) / 100;
  }

  function formatCurrency(value, currency = defaultCurrency) {
    const amount = Number(value || 0);
    const decimals = Number(currency.decimals || 2);
    const separator = currency.thousands || ",";
    const fixed = amount.toFixed(decimals);
    const parts = fixed.split(".");
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, separator);
    const result = decimals > 0 ? `${parts[0]}.${parts[1]}` : parts[0];
    return currency.position === "after" ? `${result}${currency.symbol}` : `${currency.symbol}${result}`;
  }

  function formatPercent(value) {
    return `${Number(value || 0).toFixed(2)}%`;
  }

  function formatIsoDate(year, month, day) {
    const paddedMonth = String(month).padStart(2, "0");
    const paddedDay = String(day).padStart(2, "0");
    return `${year}-${paddedMonth}-${paddedDay}`;
  }

  function buildPaymentDate(monthIndex, startMonth, startYear) {
    const date = new Date(startYear, startMonth - 1 + monthIndex, 1);
    return {
      iso: formatIsoDate(date.getFullYear(), date.getMonth() + 1, date.getDate()),
      label: `${monthNames[date.getMonth() + 1] || ""} ${date.getFullYear()}`,
      year: date.getFullYear(),
    };
  }

  function renderSummaryList(target, items, currency = defaultCurrency) {
    if (!target) {
      return;
    }

    target.innerHTML = items
      .map(
        (item) => `
          <div class="amc-summary-row">
            <dt>${item.label}</dt>
            <dd>${item.type === "currency" ? formatCurrency(item.value, currency) : item.value}</dd>
          </div>
        `
      )
      .join("");
  }

  function tokenizeFormula(formula) {
    const tokens = [];
    const source = String(formula || "").trim();
    let i = 0;
    let previous = null;

    while (i < source.length) {
      const char = source[i];

      if (/\s/.test(char)) {
        i += 1;
        continue;
      }

      if (/[0-9.]/.test(char)) {
        let num = char;
        i += 1;
        while (i < source.length && /[0-9.]/.test(source[i])) {
          num += source[i];
          i += 1;
        }
        if ((num.match(/\./g) || []).length > 1) {
          throw new Error("Invalid number");
        }
        tokens.push(num);
        previous = num;
        continue;
      }

      if (char === "{") {
        let variable = char;
        i += 1;
        while (i < source.length && source[i] !== "}") {
          variable += source[i];
          i += 1;
        }
        if (i >= source.length) {
          throw new Error("Unclosed variable token");
        }
        variable += source[i];
        i += 1;
        if (!/^\{[a-z0-9_]+\}$/i.test(variable)) {
          throw new Error("Invalid variable token");
        }
        tokens.push(variable);
        previous = variable;
        continue;
      }

      if (["+", "-", "*", "/", "(", ")"].includes(char)) {
        if (char === "-" && (!previous || ["+", "-", "*", "/", "("].includes(previous))) {
          tokens.push("0");
        }
        tokens.push(char);
        previous = char;
        i += 1;
        continue;
      }

      throw new Error(`Unsupported character: ${char}`);
    }

    return tokens;
  }

  function toRpn(tokens) {
    const output = [];
    const stack = [];

    tokens.forEach((token) => {
      if (!Number.isNaN(Number(token))) {
        output.push(token);
        return;
      }

      if (operators[token]) {
        while (stack.length) {
          const top = stack[stack.length - 1];
          if (operators[top] && operators[top].precedence >= operators[token].precedence) {
            output.push(stack.pop());
          } else {
            break;
          }
        }
        stack.push(token);
        return;
      }

      if (token === "(") {
        stack.push(token);
        return;
      }

      if (token === ")") {
        while (stack.length && stack[stack.length - 1] !== "(") {
          output.push(stack.pop());
        }
        if (!stack.length) {
          throw new Error("Mismatched parentheses");
        }
        stack.pop();
      }
    });

    while (stack.length) {
      const token = stack.pop();
      if (token === "(" || token === ")") {
        throw new Error("Mismatched parentheses");
      }
      output.push(token);
    }

    return output;
  }

  function evaluateFormula(formula, variables) {
    const resolved = tokenizeFormula(formula).map((token) => {
      const match = token.match(/^\{([a-z0-9_]+)\}$/i);
      if (!match) {
        return token;
      }
      const key = match[1];
      if (!(key in variables)) {
        throw new Error(`Unknown variable: ${key}`);
      }
      return String(Number(variables[key] || 0));
    });

    const rpn = toRpn(resolved);
    const stack = [];

    rpn.forEach((token) => {
      if (!Number.isNaN(Number(token))) {
        stack.push(Number(token));
        return;
      }

      if (stack.length < 2) {
        throw new Error("Missing operands");
      }

      const right = stack.pop();
      const left = stack.pop();
      stack.push(operators[token].fn(left, right));
    });

    if (stack.length !== 1 || Number.isNaN(stack[0])) {
      throw new Error("Invalid formula");
    }

    return stack[0];
  }

  function calculateMonthlyPI(principal, monthlyRate, totalMonths) {
    if (totalMonths <= 0) {
      return 0;
    }
    if (monthlyRate === 0) {
      return principal / totalMonths;
    }
    const factor = Math.pow(1 + monthlyRate, totalMonths);
    return principal * ((monthlyRate * factor) / (factor - 1));
  }

  function downloadBlobFile(content, filename, mimeType) {
    const link = document.createElement("a");
    link.href = URL.createObjectURL(new Blob([content], { type: mimeType }));
    link.download = filename;
    link.click();
    URL.revokeObjectURL(link.href);
  }

  function initializeMortgage(root) {
    const settings = JSON.parse(root.getAttribute("data-settings"));
    const state = {
      root,
      settings,
      currency: config.currency || defaultCurrency,
      values: {},
      derived: {},
      inputs: {},
      message: root.querySelector(".amc-validation-message"),
    };

    root.querySelectorAll("[data-field]").forEach((field) => {
      state.inputs[field.getAttribute("data-field")] = field;
    });

    function calculateBiweeklyComparison(monthlyPI) {
      const formulas = state.settings.formulas;
      const annualRate = clampNumber(state.values.annual_interest_rate);
      const multiplier = evaluateFormula(formulas.biweekly_payment_multiplier, {
        monthly_principal_interest: monthlyPI,
      });
      const paymentsPerYear = Math.max(
        1,
        Math.round(evaluateFormula(formulas.payments_per_year, { payments_per_year: 26 }))
      );
      const periodicRate = annualRate / 100 / paymentsPerYear;
      const biweeklyPayment = monthlyPI * multiplier;
      let balance = state.derived.loanAmount;
      let totalInterest = 0;
      let periods = 0;

      while (balance > 0.01 && periods < 3000) {
        const interest = balance * periodicRate;
        let principalPaid = Math.max(0, biweeklyPayment - interest);
        if (principalPaid > balance) {
          principalPaid = balance;
        }
        balance -= principalPaid;
        totalInterest += interest;
        periods += 1;
      }

      const standardMonths = state.derived.totalMonths;
      const biweeklyMonths = Math.round((periods / paymentsPerYear) * 12);
      const standardInterest = monthlyPI * standardMonths - state.derived.loanAmount;
      const startDate = new Date(state.values.start_year, state.values.start_month - 1, 1);
      const standardPayoff = new Date(startDate.getFullYear(), startDate.getMonth() + standardMonths, 1);
      const biweeklyPayoff = new Date(
        startDate.getTime() + Math.floor((periods / paymentsPerYear) * 365) * 24 * 60 * 60 * 1000
      );

      return {
        monthly_payment: monthlyPI,
        biweekly_payment: biweeklyPayment,
        standard_payoff_date: `${monthNames[standardPayoff.getMonth() + 1]} ${standardPayoff.getFullYear()}`,
        biweekly_payoff_date: `${monthNames[biweeklyPayoff.getMonth() + 1]} ${biweeklyPayoff.getFullYear()}`,
        standard_total_interest: standardInterest,
        biweekly_total_interest: totalInterest,
        total_interest_savings: Math.max(0, standardInterest - totalInterest),
        months_saved: Math.max(0, standardMonths - biweeklyMonths),
        years_saved: Math.max(0, (standardMonths - biweeklyMonths) / 12),
      };
    }

    function syncDownPayment(changedField) {
      const homeValue = clampNumber(state.values.home_value);
      if (changedField === "down_payment_percent") {
        state.values.down_payment = roundMoney((homeValue * clampNumber(state.values.down_payment_percent)) / 100);
      } else if (changedField === "home_value" || changedField === "down_payment") {
        state.values.down_payment_percent = homeValue > 0 ? (clampNumber(state.values.down_payment) / homeValue) * 100 : 0;
      }

      if (state.settings.general.loan_amount_editable !== "yes") {
        state.values.loan_amount = Math.max(0, homeValue - clampNumber(state.values.down_payment));
      } else if (changedField === "loan_amount" || changedField === "home_value") {
        state.values.down_payment = Math.max(0, homeValue - clampNumber(state.values.loan_amount));
        state.values.down_payment_percent = homeValue > 0 ? (clampNumber(state.values.down_payment) / homeValue) * 100 : 0;
      }
    }

    function updateFieldValues() {
      Object.entries(state.inputs).forEach(([key, input]) => {
        const value = state.values[key];
        if (input.type === "number") {
          input.value = Number(value || 0).toFixed(2).replace(/\.00$/, "");
        } else {
          input.value = value;
        }
      });
    }

    function renderChart() {
      const container = state.root.querySelector("[data-chart]");
      const legend = state.root.querySelector("[data-chart-legend]");
      if (!container || !legend) {
        return;
      }

      const colors = String(state.settings.styling.chart_colors || "")
        .split(",")
        .map((item) => item.trim())
        .filter(Boolean);
      const slices = state.derived.chartSlices.filter((item) => item.value > 0);
      const total = slices.reduce((sum, item) => sum + item.value, 0) || 1;
      let current = 0;

      const gradient = slices
        .map((slice, index) => {
          const start = current;
          const size = (slice.value / total) * 100;
          current += size;
          return `${colors[index % colors.length] || "#94a3b8"} ${start}% ${current}%`;
        })
        .join(", ");

      container.style.background = `conic-gradient(${gradient})`;
      legend.innerHTML = slices
        .map(
          (slice, index) => `
            <li>
              <span class="amc-chart-swatch" style="background:${colors[index % colors.length] || "#94a3b8"}"></span>
              <span>${slice.label}</span>
              <strong>${formatCurrency(slice.value, state.currency)}</strong>
            </li>
          `
        )
        .join("");
    }

    function renderSchedule() {
      const body = state.root.querySelector("[data-amortization-body]");
      const yearFilter = state.root.querySelector('[data-filter="year"]');
      const searchField = state.root.querySelector('[data-filter="search"]');

      if (!body || !yearFilter || !searchField) {
        return;
      }

      const selectedYear = yearFilter.value || "";
      const query = searchField.value.trim().toLowerCase();
      const years = [...new Set(state.derived.schedule.map((row) => row.year))];
      yearFilter.innerHTML = [`<option value="">${config.i18n.allYears}</option>`]
        .concat(years.map((year) => `<option value="${year}" ${String(year) === selectedYear ? "selected" : ""}>${year}</option>`))
        .join("");

      const rows = state.derived.schedule.filter((row) => {
        const yearMatch = !selectedYear || String(row.year) === selectedYear;
        const searchMatch =
          !query ||
          String(row.payment_number).includes(query) ||
          row.payment_label.toLowerCase().includes(query) ||
          row.payment_date.toLowerCase().includes(query);
        return yearMatch && searchMatch;
      });

      body.innerHTML = rows
        .map(
          (row) => `
            <tr>
              <td>${row.payment_number}</td>
              <td>${row.payment_label}</td>
              <td>${formatCurrency(row.beginning_balance, state.currency)}</td>
              <td>${formatCurrency(row.monthly_payment, state.currency)}</td>
              <td>${formatCurrency(row.principal_paid, state.currency)}</td>
              <td>${formatCurrency(row.interest_paid, state.currency)}</td>
              <td>${formatCurrency(row.pmi_paid, state.currency)}</td>
              <td>${formatCurrency(row.property_tax_paid, state.currency)}</td>
              <td>${formatCurrency(row.home_insurance, state.currency)}</td>
              <td>${formatCurrency(row.hoa_fee, state.currency)}</td>
              <td>${formatCurrency(row.extra_payment, state.currency)}</td>
              <td>${formatCurrency(row.ending_balance, state.currency)}</td>
            </tr>
          `
        )
        .join("");
    }

    function calculateState() {
      const values = state.values;
      const formulas = state.settings.formulas;
      const general = state.settings.general;

      const homeValue = clampNumber(values.home_value);
      const downPayment = clampNumber(values.down_payment);
      const annualInterestRate = clampNumber(values.annual_interest_rate);
      const loanTermYears = Math.max(1, clampNumber(values.loan_term_years));

      const formulaBase = {
        home_value: homeValue,
        down_payment: downPayment,
        loan_amount: Math.max(0, homeValue - downPayment),
        annual_interest_rate: annualInterestRate,
        loan_term_years: loanTermYears,
        scheduled_extra_payment: clampNumber(values.extra_payment),
        extra_payment: clampNumber(values.extra_payment),
      };

      const loanAmount = Math.max(0, evaluateFormula(formulas.loan_amount, formulaBase));
      const monthlyInterestRate = evaluateFormula(formulas.monthly_interest_rate, {
        annual_interest_rate: annualInterestRate,
        monthly_interest_rate: annualInterestRate / 100 / 12,
      });
      const totalMonths = Math.max(
        1,
        Math.round(
          evaluateFormula(formulas.total_months, {
            loan_term_years: loanTermYears,
            total_months: loanTermYears * 12,
          })
        )
      );
      const monthlyPI = calculateMonthlyPI(loanAmount, monthlyInterestRate, totalMonths);
      const propertyTaxMode = values.property_tax_mode;
      const monthlyPropertyTax = evaluateFormula(
        propertyTaxMode === "fixed" ? formulas.monthly_property_tax_fixed : formulas.monthly_property_tax_percentage,
        {
          home_value: homeValue,
          property_tax_rate: clampNumber(values.property_tax_value),
          annual_property_tax: clampNumber(values.property_tax_value),
        }
      );
      const monthlyHomeInsurance = evaluateFormula(formulas.monthly_home_insurance, {
        annual_home_insurance: clampNumber(values.annual_home_insurance),
      });
      const pmiThreshold = evaluateFormula(formulas.pmi_threshold, {
        ltv: 100,
        loan_balance: loanAmount,
        home_value: homeValue,
        pmi_threshold_value: Number(general.pmi_ltv_threshold || 80),
      });
      const extraPayment = Math.max(
        0,
        evaluateFormula(formulas.extra_payment_handling, {
          scheduled_extra_payment: clampNumber(values.extra_payment),
          extra_payment: clampNumber(values.extra_payment),
        })
      );

      let balance = loanAmount;
      let totalInterest = 0;
      let totalPropertyTax = 0;
      let totalPmi = 0;
      let totalHomeInsurance = 0;
      let totalHoa = 0;
      let totalPaid = 0;
      let pmiEndDate = "Never";
      let pmiPayments = 0;
      let monthlyPmiFirst = 0;
      let monthlyPaymentAfterPmi =
        monthlyPI + monthlyPropertyTax + monthlyHomeInsurance + clampNumber(values.monthly_hoa) + extraPayment;
      const schedule = [];

      for (let index = 0; index < totalMonths && balance > 0.01; index += 1) {
        const beginningBalance = balance;
        const interest = roundMoney(beginningBalance * monthlyInterestRate);
        let principalPaid = roundMoney(monthlyPI - interest);
        principalPaid = Math.max(0, principalPaid);

        const ltv = homeValue > 0 ? (beginningBalance / homeValue) * 100 : 0;
        let monthlyPmi = 0;

        if (ltv > pmiThreshold) {
          monthlyPmi = Math.max(
            0,
            evaluateFormula(formulas.monthly_pmi, {
              loan_balance: beginningBalance,
              pmi_rate: clampNumber(values.pmi_rate),
              ltv,
            })
          );
          pmiPayments += 1;
          if (index === 0) {
            monthlyPmiFirst = monthlyPmi;
          }
        } else if (pmiEndDate === "Never") {
          pmiEndDate = buildPaymentDate(index, values.start_month, values.start_year).label;
        }

        let appliedExtraPayment = Math.min(extraPayment, Math.max(0, beginningBalance - principalPaid));
        if (principalPaid + appliedExtraPayment > beginningBalance) {
          principalPaid = Math.min(principalPaid, beginningBalance);
          appliedExtraPayment = Math.max(0, beginningBalance - principalPaid);
        }

        balance = roundMoney(Math.max(0, beginningBalance - principalPaid - appliedExtraPayment));

        const totalMonthlyPayment = evaluateFormula(formulas.total_monthly_payment, {
          monthly_principal_interest: monthlyPI,
          monthly_property_tax: monthlyPropertyTax,
          monthly_pmi: monthlyPmi,
          monthly_home_insurance: monthlyHomeInsurance,
          monthly_hoa: clampNumber(values.monthly_hoa),
          extra_payment: appliedExtraPayment,
        });

        const dateData = buildPaymentDate(index, values.start_month, values.start_year);

        schedule.push({
          payment_number: index + 1,
          payment_date: dateData.iso,
          payment_label: dateData.label,
          beginning_balance: beginningBalance,
          monthly_payment: totalMonthlyPayment,
          principal_paid: principalPaid,
          interest_paid: interest,
          pmi_paid: monthlyPmi,
          property_tax_paid: monthlyPropertyTax,
          home_insurance: monthlyHomeInsurance,
          hoa_fee: clampNumber(values.monthly_hoa),
          extra_payment: appliedExtraPayment,
          ending_balance: balance,
          year: dateData.year,
        });

        totalInterest += interest;
        totalPropertyTax += monthlyPropertyTax;
        totalPmi += monthlyPmi;
        totalHomeInsurance += monthlyHomeInsurance;
        totalHoa += clampNumber(values.monthly_hoa);
        totalPaid += totalMonthlyPayment;
      }

      const lastPayment = schedule[schedule.length - 1];
      const payoffDate = lastPayment ? lastPayment.payment_label : "";
      const monthlyTotalPayment =
        monthlyPI + monthlyPropertyTax + monthlyPmiFirst + monthlyHomeInsurance + clampNumber(values.monthly_hoa) + extraPayment;
      const estimatedMonthlyPayment =
        values.payment_frequency === "biweekly" ? monthlyTotalPayment / 2 : monthlyTotalPayment;

      state.derived = {
        loanAmount,
        monthlyInterestRate,
        totalMonths,
        monthlyPI,
        monthlyPropertyTax,
        monthlyHomeInsurance,
        estimatedMonthlyPayment,
        monthlyPmi: monthlyPmiFirst,
        monthlyPaymentAfterPmi,
        schedule,
        payoffDate,
        pmiEndDate,
        pmiPayments,
        totalInterest,
        totalPropertyTax,
        totalPmi,
        totalHomeInsurance,
        totalHoa,
        totalPaid,
        totalLifeCost: totalPaid + downPayment,
        downPaymentPercent: homeValue > 0 ? (downPayment / homeValue) * 100 : 0,
        ltv: homeValue > 0 ? (loanAmount / homeValue) * 100 : 0,
        biweekly: calculateBiweeklyComparison(monthlyPI),
        chartSlices: [
          { label: "Principal", value: loanAmount },
          { label: "Interest", value: totalInterest },
          { label: "Property Tax", value: totalPropertyTax },
          { label: "PMI", value: totalPmi },
          { label: "Home Insurance", value: totalHomeInsurance },
          { label: "HOA", value: totalHoa },
          { label: "Down Payment", value: downPayment },
        ],
      };
    }

    function renderState() {
      const outputs = state.root.querySelectorAll("[data-output]");
      outputs.forEach((node) => {
        const key = node.getAttribute("data-output");
        const valueMap = {
          estimated_monthly_payment: formatCurrency(state.derived.estimatedMonthlyPayment, state.currency),
          monthly_principal_interest: formatCurrency(state.derived.monthlyPI, state.currency),
          monthly_property_tax: formatCurrency(state.derived.monthlyPropertyTax, state.currency),
          monthly_pmi: formatCurrency(state.derived.monthlyPmi, state.currency),
          monthly_home_insurance: formatCurrency(state.derived.monthlyHomeInsurance, state.currency),
          monthly_hoa: formatCurrency(state.values.monthly_hoa, state.currency),
          extra_payment: formatCurrency(state.values.extra_payment, state.currency),
          monthly_payment_after_pmi: formatCurrency(state.derived.monthlyPaymentAfterPmi, state.currency),
          selected_frequency_note:
            state.values.payment_frequency === "biweekly"
              ? `${state.settings.labels.payment_biweekly}: ${formatCurrency(state.derived.estimatedMonthlyPayment, state.currency)}`
              : state.settings.labels.payment_monthly,
        };
        node.textContent = valueMap[key] || "";
      });

      renderSummaryList(
        state.root.querySelector('[data-summary="loan"]'),
        [
          { label: state.settings.labels.home_value, value: state.values.home_value, type: "currency" },
          { label: state.settings.labels.down_payment_amount, value: state.values.down_payment, type: "currency" },
          { label: state.settings.labels.down_payment_percent, value: formatPercent(state.derived.downPaymentPercent), type: "text" },
          { label: state.settings.labels.loan_amount, value: state.derived.loanAmount, type: "currency" },
          { label: state.settings.labels.interest_rate, value: formatPercent(state.values.annual_interest_rate), type: "text" },
          { label: state.settings.labels.loan_term, value: `${state.values.loan_term_years} years`, type: "text" },
          { label: state.settings.labels.total_interest_paid, value: state.derived.totalInterest, type: "currency" },
          { label: state.settings.labels.total_property_tax_paid, value: state.derived.totalPropertyTax, type: "currency" },
          { label: state.settings.labels.total_pmi_paid, value: state.derived.totalPmi, type: "currency" },
          { label: state.settings.labels.total_home_insurance_paid, value: state.derived.totalHomeInsurance, type: "currency" },
          { label: state.settings.labels.total_hoa_paid, value: state.derived.totalHoa, type: "currency" },
          { label: state.settings.labels.total_amount_paid, value: state.derived.totalLifeCost, type: "currency" },
          { label: state.settings.labels.loan_payoff_date, value: state.derived.payoffDate, type: "text" },
          { label: state.settings.labels.pmi_end_date, value: state.derived.pmiEndDate, type: "text" },
          { label: state.settings.labels.number_of_pmi_payments, value: String(state.derived.pmiPayments), type: "text" },
        ],
        state.currency
      );

      const biweeklyTarget = state.root.querySelector('[data-summary="biweekly"]');
      if (biweeklyTarget) {
        renderSummaryList(
          biweeklyTarget,
          [
            { label: state.settings.labels.monthly_payment_amount, value: state.derived.biweekly.monthly_payment, type: "currency" },
            { label: state.settings.labels.biweekly_payment_amount, value: state.derived.biweekly.biweekly_payment, type: "currency" },
            { label: state.settings.labels.standard_payoff_date, value: state.derived.biweekly.standard_payoff_date, type: "text" },
            { label: state.settings.labels.biweekly_payoff_date, value: state.derived.biweekly.biweekly_payoff_date, type: "text" },
            { label: state.settings.labels.standard_total_interest, value: state.derived.biweekly.standard_total_interest, type: "currency" },
            { label: state.settings.labels.biweekly_total_interest, value: state.derived.biweekly.biweekly_total_interest, type: "currency" },
            { label: state.settings.labels.total_interest_savings, value: state.derived.biweekly.total_interest_savings, type: "currency" },
            { label: state.settings.labels.time_saved, value: `${state.derived.biweekly.months_saved} months (${state.derived.biweekly.years_saved.toFixed(1)} years)`, type: "text" },
          ],
          state.currency
        );
      }

      renderChart();
      renderSchedule();
    }

    function setDefaultValues() {
      const general = state.settings.general;
      state.values = {
        home_value: Number(general.default_home_value || 0),
        down_payment: Number(general.default_down_payment || 0),
        down_payment_percent: 0,
        loan_amount: Math.max(0, Number(general.default_home_value || 0) - Number(general.default_down_payment || 0)),
        annual_interest_rate: Number(general.default_interest_rate || 0),
        loan_term_years: Number(general.default_loan_term || 30),
        start_month: Number(general.default_start_month || 1),
        start_year: Number(general.default_start_year || new Date().getFullYear()),
        property_tax_mode: general.property_tax_mode || "percentage",
        property_tax_value: Number(general.default_property_tax || 0),
        pmi_rate: Number(general.default_pmi_rate || 0),
        annual_home_insurance: Number(general.default_home_insurance || 0),
        monthly_hoa: Number(general.default_hoa_fee || 0),
        extra_payment: Number(general.default_extra_payment || 0),
        payment_frequency: state.inputs.payment_frequency ? "monthly" : "monthly",
      };
      syncDownPayment("home_value");
    }

    function updateCalculator(changedField) {
      try {
        syncDownPayment(changedField);
        calculateState();
        updateFieldValues();
        renderState();
        state.message.textContent = "";
      } catch (error) {
        state.message.textContent = error.message || "Calculation error";
      }
    }

    async function downloadCsv() {
      const formData = new FormData();
      formData.append("action", config.csvAction);
      formData.append("nonce", config.nonce);
      formData.append("schedule", JSON.stringify(state.derived.schedule));

      const response = await fetch(config.ajaxUrl, {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      });
      const payload = await response.json();
      if (!payload.success) {
        throw new Error(config.i18n.downloadFailed);
      }

      const bytes = atob(payload.data.content);
      const buffer = new Uint8Array(bytes.length);
      for (let i = 0; i < bytes.length; i += 1) {
        buffer[i] = bytes.charCodeAt(i);
      }
      downloadBlobFile(buffer, payload.data.filename, "text/csv;charset=utf-8;");
    }

    setDefaultValues();
    updateFieldValues();
    updateCalculator("home_value");

    Object.entries(state.inputs).forEach(([key, input]) => {
      const handler = () => {
        state.values[key] = input.type === "number" ? clampNumber(input.value) : input.value;
        updateCalculator(key);
      };
      input.addEventListener("input", handler);
      input.addEventListener("change", handler);
    });

    root.querySelector(".amc-reset-button")?.addEventListener("click", () => {
      setDefaultValues();
      updateFieldValues();
      updateCalculator("home_value");
    });

    root.querySelector(".amc-toggle-table")?.addEventListener("click", (event) => {
      const tools = root.querySelector(".amc-amortization-tools");
      const table = root.querySelector(".amc-table-wrap");
      const isHidden = tools.hasAttribute("hidden");
      tools.toggleAttribute("hidden", !isHidden);
      table.toggleAttribute("hidden", !isHidden);
      event.currentTarget.textContent = isHidden
        ? settings.labels.hide_amortization
        : settings.labels.show_amortization;
    });

    root.querySelector('[data-filter="year"]')?.addEventListener("change", () => renderSchedule());
    root.querySelector('[data-filter="search"]')?.addEventListener("input", () => renderSchedule());
    root.querySelector('[data-action="download-csv"]')?.addEventListener("click", async () => {
      try {
        await downloadCsv();
      } catch (error) {
        state.message.textContent = error.message || config.i18n.downloadFailed;
      }
    });
    root.querySelector('[data-action="print"]')?.addEventListener("click", () => window.print());
  }

  function initializeRoi(root) {
    const state = {
      root,
      currency: config.currency || defaultCurrency,
      values: {},
      inputs: {},
      message: root.querySelector(".amc-validation-message"),
    };

    root.querySelectorAll("[data-field]").forEach((field) => {
      state.inputs[field.getAttribute("data-field")] = field;
    });

    function readValues() {
      Object.entries(state.inputs).forEach(([key, input]) => {
        state.values[key] = input.value;
      });
    }

    function hasMissingRequiredFields() {
      return Object.values(state.inputs).some((input) => input.dataset.required === "true" && input.value.trim() === "");
    }

    function getNumericValue(key) {
      return clampNumber(state.values[key]);
    }

    function renderEmptyState() {
      const outputs = root.querySelectorAll("[data-output]");
      outputs.forEach((node) => {
        node.textContent = formatCurrency(0, state.currency);
      });
      renderSummaryList(root.querySelector('[data-summary="roi-results"]'), [], state.currency);
      const formulas = root.querySelector('[data-summary="roi-formulas"]');
      if (formulas) {
        formulas.innerHTML = "";
      }
    }

    function calculate() {
      readValues();

      if (hasMissingRequiredFields()) {
        state.message.textContent = "Complete all required fields to calculate NOI.";
        renderEmptyState();
        return;
      }

      const monthlyRent = getNumericValue("monthly_rent");
      const unitCount = getNumericValue("unit_count");
      const vacancyRate = getNumericValue("vacancy_rate");
      const fixedExpenses = getNumericValue("fixed_expenses");
      const variableExpenses = getNumericValue("variable_expenses");
      const reserves = getNumericValue("reserves");
      const annualDebtService = getNumericValue("annual_debt_service");

      const pgi = roundMoney(monthlyRent * 12 * unitCount);
      const vacancyLoss = roundMoney(pgi * (vacancyRate / 100));
      const egi = roundMoney(pgi - vacancyLoss);
      const operatingExpenses = roundMoney(fixedExpenses + variableExpenses + reserves);
      const noi = roundMoney(egi - operatingExpenses);

      root.querySelector('[data-output="noi"]').textContent = formatCurrency(noi, state.currency);

      renderSummaryList(
        root.querySelector('[data-summary="roi-results"]'),
        [
          { label: "Potential Gross Income (PGI)", value: pgi, type: "currency" },
          { label: "Vacancy Loss", value: vacancyLoss, type: "currency" },
          { label: "Effective Gross Income (EGI)", value: egi, type: "currency" },
          { label: "Operating Expenses", value: operatingExpenses, type: "currency" },
          { label: "Net Operating Income (NOI)", value: noi, type: "currency" },
          { label: "Annual Debt Service", value: annualDebtService, type: "currency" },
        ],
        state.currency
      );

      const formulas = root.querySelector('[data-summary="roi-formulas"]');
      if (formulas) {
        formulas.innerHTML = [
          {
            label: "PGI",
            formula: `${formatCurrency(monthlyRent, state.currency)} × 12 × ${unitCount} = ${formatCurrency(pgi, state.currency)}`,
          },
          {
            label: "Vacancy Loss",
            formula: `${formatCurrency(pgi, state.currency)} × ${formatPercent(vacancyRate)} = ${formatCurrency(vacancyLoss, state.currency)}`,
          },
          {
            label: "EGI",
            formula: `${formatCurrency(pgi, state.currency)} − ${formatCurrency(vacancyLoss, state.currency)} = ${formatCurrency(egi, state.currency)}`,
          },
          {
            label: "Operating Expenses",
            formula: `${formatCurrency(fixedExpenses, state.currency)} + ${formatCurrency(variableExpenses, state.currency)} + ${formatCurrency(reserves, state.currency)} = ${formatCurrency(operatingExpenses, state.currency)}`,
          },
          {
            label: "NOI",
            formula: `${formatCurrency(egi, state.currency)} − ${formatCurrency(operatingExpenses, state.currency)} = ${formatCurrency(noi, state.currency)}`,
          },
          {
            label: "Debt Service Note",
            formula: `${formatCurrency(annualDebtService, state.currency)} is excluded from NOI.`,
          },
        ]
          .map(
            (item) => `
              <div class="amc-formula-item">
                <strong>${item.label}</strong>
                <span>${item.formula}</span>
              </div>
            `
          )
          .join("");
      }

      state.message.textContent = "";
    }

    root.querySelectorAll("[data-field]").forEach((input) => {
      const handler = () => {
        if (input.type === "number" && Number(input.value) < 0) {
          input.value = "0";
        }
        calculate();
      };
      input.addEventListener("input", handler);
      input.addEventListener("change", handler);
    });

    root.querySelector('[data-action="reset-roi"]')?.addEventListener("click", () => {
      Object.values(state.inputs).forEach((input) => {
        input.value = "";
      });
      state.message.textContent = "";
      renderEmptyState();
    });

    renderEmptyState();
  }

  function initializeNetSheet(root) {
    const state = {
      root,
      currency: config.currency || defaultCurrency,
      mode: root.dataset.mode === "seller" ? "seller" : "buyer",
      values: {},
      inputs: {},
      message: root.querySelector(".amc-validation-message"),
    };

    root.querySelectorAll("[data-field]").forEach((field) => {
      state.inputs[field.getAttribute("data-field")] = field;
    });

    function getNumericValue(key) {
      return clampNumber(state.inputs[key]?.value || 0);
    }

    function setMode(mode) {
      state.mode = mode === "seller" ? "seller" : "buyer";
      root.dataset.mode = state.mode;

      root.querySelectorAll("[data-mode-panel]").forEach((panel) => {
        panel.classList.toggle("amc-hidden", panel.getAttribute("data-mode-panel") !== state.mode);
      });

      root.querySelectorAll("[data-mode-switch]").forEach((button) => {
        button.classList.toggle("is-active", button.getAttribute("data-mode-switch") === state.mode);
      });

      calculate();
    }

    function renderPrimary(amount, label) {
      const amountNode = root.querySelector('[data-output="net-sheet-primary"]');
      const labelNode = root.querySelector('[data-output="net-sheet-primary-label"]');
      if (amountNode) {
        amountNode.textContent = formatCurrency(amount, state.currency);
      }
      if (labelNode) {
        labelNode.textContent = label;
      }
    }

    function calculateBuyer() {
      const purchasePrice = getNumericValue("buyer_purchase_price");
      const downPayment = getNumericValue("buyer_down_payment");
      const closingCosts = getNumericValue("buyer_closing_costs");
      const lenderFees = getNumericValue("buyer_lender_fees");
      const inspectionAppraisal = getNumericValue("buyer_inspection_appraisal");
      const titleEscrow = getNumericValue("buyer_title_escrow");
      const tax = getNumericValue("buyer_tax");
      const otherCosts = getNumericValue("buyer_other_costs");
      const sellerCredits = getNumericValue("buyer_seller_credits");
      const earnestMoney = getNumericValue("buyer_earnest_money");

      const loanAmount = Math.max(0, purchasePrice - downPayment);
      const totalClosing = roundMoney(
        closingCosts + lenderFees + inspectionAppraisal + titleEscrow + tax + otherCosts
      );
      const totalCashRequired = roundMoney(downPayment + totalClosing);
      const estimatedCashToClose = roundMoney(Math.max(0, totalCashRequired - sellerCredits - earnestMoney));

      renderPrimary(estimatedCashToClose, "Estimated Cash To Close");
      renderSummaryList(
        root.querySelector('[data-summary="net-sheet-results"]'),
        [
          { label: "Purchase Price", value: purchasePrice, type: "currency" },
          { label: "Down Payment", value: downPayment, type: "currency" },
          { label: "Estimated Loan Amount", value: loanAmount, type: "currency" },
          { label: "Total Closing Costs", value: totalClosing, type: "currency" },
          { label: "Seller Credits", value: sellerCredits, type: "currency" },
          { label: "Earnest Money", value: earnestMoney, type: "currency" },
          { label: "Estimated Cash To Close", value: estimatedCashToClose, type: "currency" },
        ],
        state.currency
      );
    }

    function calculateSeller() {
      const salePrice = getNumericValue("seller_sale_price");
      const mortgagePayoff = getNumericValue("seller_mortgage_payoff");
      const commissionRate = getNumericValue("seller_commission_rate");
      const closingCosts = getNumericValue("seller_closing_costs");
      const titleEscrow = getNumericValue("seller_title_escrow");
      const tax = getNumericValue("seller_tax");
      const hoaProrations = getNumericValue("seller_hoa_prorations");
      const concessionsRepairs = getNumericValue("seller_concessions_repairs");
      const otherFees = getNumericValue("seller_other_fees");

      const commissionAmount = roundMoney(salePrice * (commissionRate / 100));
      const totalDeductions = roundMoney(
        mortgagePayoff + commissionAmount + closingCosts + titleEscrow + tax + hoaProrations + concessionsRepairs + otherFees
      );
      const estimatedNet = roundMoney(Math.max(0, salePrice - totalDeductions));

      renderPrimary(estimatedNet, "Estimated Net Proceeds");
      renderSummaryList(
        root.querySelector('[data-summary="net-sheet-results"]'),
        [
          { label: "Sale Price", value: salePrice, type: "currency" },
          { label: "Mortgage Payoff", value: mortgagePayoff, type: "currency" },
          { label: "Commission", value: commissionAmount, type: "currency" },
          { label: "Closing Costs", value: closingCosts, type: "currency" },
          { label: "Other Deductions", value: titleEscrow + tax + hoaProrations + concessionsRepairs + otherFees, type: "currency" },
          { label: "Total Deductions", value: totalDeductions, type: "currency" },
          { label: "Estimated Net Proceeds", value: estimatedNet, type: "currency" },
        ],
        state.currency
      );
    }

    function calculate() {
      const requiredField =
        state.mode === "buyer" ? state.inputs.buyer_purchase_price : state.inputs.seller_sale_price;

      if (!requiredField || requiredField.value.trim() === "") {
        renderPrimary(0, state.mode === "buyer" ? "Estimated Cash To Close" : "Estimated Net Proceeds");
        renderSummaryList(root.querySelector('[data-summary="net-sheet-results"]'), [], state.currency);
        state.message.textContent =
          state.mode === "buyer" ? "Enter the purchase price to calculate the buyer net sheet." : "Enter the sale price to calculate the seller net sheet.";
        return;
      }

      state.message.textContent = "";
      if (state.mode === "buyer") {
        calculateBuyer();
      } else {
        calculateSeller();
      }
    }

    root.querySelectorAll("[data-field]").forEach((input) => {
      const handler = () => {
        if (input.type === "number" && Number(input.value) < 0) {
          input.value = "0";
        }
        calculate();
      };
      input.addEventListener("input", handler);
      input.addEventListener("change", handler);
    });

    root.querySelectorAll("[data-mode-switch]").forEach((button) => {
      button.addEventListener("click", () => setMode(button.getAttribute("data-mode-switch")));
    });

    root.querySelector('[data-action="reset-net-sheet"]')?.addEventListener("click", () => {
      Object.values(state.inputs).forEach((input) => {
        input.value = "";
      });
      calculate();
    });

    root.querySelector('[data-action="print"]')?.addEventListener("click", () => window.print());
    setMode(state.mode);
  }

  instances.forEach((root) => {
    const type = root.getAttribute("data-calculator");
    if (type === "mortgage") {
      initializeMortgage(root);
      return;
    }
    if (type === "roi") {
      initializeRoi(root);
      return;
    }
    if (type === "net-sheet") {
      initializeNetSheet(root);
    }
  });
})();
