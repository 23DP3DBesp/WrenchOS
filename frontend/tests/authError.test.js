import { test } from 'node:test'
import assert from 'node:assert/strict'
import { authError } from '../src/services/authError.js'

test('registration field errors are not obscured by a generic failure', () => {
  assert.equal(
    authError({ response: { status: 422, data: { errors: { email: ['Taken'] } } } }, true),
    '',
  )
})
test('invalid login credentials have a useful message', () => {
  assert.equal(
    authError({ response: { status: 422 } }, false),
    'The email or password is incorrect.',
  )
})
for (const [status, message] of [
  [419, 'Your session expired. Refresh the page and try again.'],
  [409, 'You are already signed in. Refresh the page to open your account.'],
  [429, 'Too many attempts. Try again in a minute.'],
  [500, 'The server could not complete the request. Please try again later.'],
  [502, 'The server could not complete the request. Please try again later.'],
]) {
  test(`HTTP ${status} gives an actionable explanation`, () => {
    assert.equal(authError({ response: { status } }, true), message)
  })
}
test('network failure does not blame form fields', () => {
  assert.equal(
    authError({}, true),
    'Could not connect to the server. Check your connection and try again.',
  )
})
test('validation without field details still shows a message', () => {
  assert.equal(authError({ response: { status: 422 } }, true), 'Check the fields and try again.')
})
