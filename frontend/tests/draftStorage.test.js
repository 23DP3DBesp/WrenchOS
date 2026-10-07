import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  readDraft,
  writeDraft,
  removeDraft,
  clearUserDrafts,
} from '../src/services/draftStorage.js'
function storage() {
  const data = new Map()
  return {
    get length() {
      return data.size
    },
    key: (i) => [...data.keys()][i],
    getItem: (key) => data.get(key) ?? null,
    setItem: (key, value) => data.set(key, value),
    removeItem: (key) => data.delete(key),
  }
}
test('drafts survive reload and remain isolated by user and order', () => {
  const db = storage()
  writeDraft(db, 1, 'note:12', 'Saved text', 1000)
  assert.equal(readDraft(db, 1, 'note:12', 1001), 'Saved text')
  assert.equal(readDraft(db, 2, 'note:12', 1001), null)
  assert.equal(readDraft(db, 1, 'note:13', 1001), null)
})
test('expired drafts are discarded', () => {
  const db = storage()
  writeDraft(db, 1, 'intake:new', { car: 'Golf' }, 1000)
  assert.equal(readDraft(db, 1, 'intake:new', 1000 + 8 * 86400000), null)
  assert.equal(db.length, 0)
})
test('logout clears only the current users drafts', () => {
  const db = storage()
  writeDraft(db, 1, 'note:12', 'one')
  writeDraft(db, 11, 'note:12', 'eleven')
  db.setItem('wrenchos-language', 'ru')
  clearUserDrafts(db, 1)
  assert.equal(readDraft(db, 1, 'note:12'), null)
  assert.equal(readDraft(db, 11, 'note:12'), 'eleven')
  assert.equal(db.getItem('wrenchos-language'), 'ru')
})
test('saving a record clears the associated draft', () => {
  const db = storage()
  writeDraft(db, 1, 'note:1', 'text')
  removeDraft(db, 1, 'note:1')
  assert.equal(readDraft(db, 1, 'note:1'), null)
})
test('disabled or full browser storage does not break the form', () => {
  const db = {
    getItem() {
      throw new Error('denied')
    },
    setItem() {
      throw new Error('quota')
    },
  }
  assert.equal(readDraft(db, 1, 'note:1'), null)
  assert.equal(writeDraft(db, 1, 'note:1', 'text'), false)
  assert.doesNotThrow(() => clearUserDrafts(db, 1))
})
test('unsigned-in users cannot persist drafts', () => {
  const db = storage()
  assert.equal(writeDraft(db, undefined, 'new', 'private'), false)
  assert.equal(db.length, 0)
})
