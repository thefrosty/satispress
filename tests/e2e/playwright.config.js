// @ts-check
module.exports = require('@thefrosty/wp-utilities-dev/e2e').createConfig({
  baseURL: 'http://127.0.0.1:8080',
  // The tests change the same site, so run them one at a time.
  overrides: { fullyParallel: false, workers: 1 }
})
