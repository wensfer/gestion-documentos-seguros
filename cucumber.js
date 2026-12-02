// Configuración de Cucumber.js para los escenarios de features/ (Gherkin en español).
// Los .feature declaran "# language: es" (Característica, Escenario, Dado, Cuando, Entonces).
module.exports = {
  default: {
    paths: ['features/**/*.feature'],
    require: ['features/support/**/*.js', 'features/step_definitions/**/*.js'],
    format: ['progress', 'summary', 'html:reports/cucumber.html'],
    formatOptions: { snippetInterface: 'async-await' },
  },
};
