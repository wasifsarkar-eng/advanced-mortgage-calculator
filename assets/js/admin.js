(function () {
  "use strict";

  const inputs = document.querySelectorAll(".amc-formula-input");

  if (!inputs.length || !window.amcAdmin) {
    return;
  }

  const vars = window.amcAdmin.exampleVariables || {};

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

  function tokenize(formula) {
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
      if (token === "(") {
        throw new Error("Mismatched parentheses");
      }
      output.push(token);
    }

    return output;
  }

  function evaluate(formula) {
    const resolvedTokens = tokenize(formula).map((token) => {
      const match = token.match(/^\{([a-z0-9_]+)\}$/i);
      if (!match) {
        return token;
      }
      const key = match[1];
      if (!(key in vars)) {
        throw new Error(`Unknown variable: ${key}`);
      }
      return String(Number(vars[key]));
    });

    const resolved = resolvedTokens.join(" ");
    const stack = [];
    toRpn(resolvedTokens).forEach((token) => {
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

    if (stack.length !== 1 || !Number.isFinite(stack[0])) {
      throw new Error("Invalid result");
    }
    return { resolved, result: stack[0] };
  }

  function renderPreview(input) {
    const target = document.getElementById(input.dataset.previewTarget);
    if (!target) {
      return;
    }

    try {
      const preview = evaluate(input.value);
      target.innerHTML = `
        <strong>${window.amcAdmin.i18n.valid}</strong>
        <div><code>${input.value}</code></div>
        <div>${preview.resolved}</div>
        <div>= ${preview.result.toFixed(4)}</div>
      `;
      target.classList.remove("is-error");
    } catch (error) {
      target.textContent = `${window.amcAdmin.i18n.invalid}: ${error.message}`;
      target.classList.add("is-error");
    }
  }

  inputs.forEach((input) => {
    renderPreview(input);
    input.addEventListener("input", () => renderPreview(input));
  });

  document.querySelectorAll(".amc-restore-formula").forEach((button) => {
    button.addEventListener("click", () => {
      const input = document.querySelector(`.amc-formula-input[data-preview-target="preview-${button.dataset.target}"]`);
      if (!input) {
        return;
      }
      input.value = input.dataset.default || "";
      renderPreview(input);
    });
  });
})();
