import test from 'node:test';
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';

globalThis.window = { SYCS_CONFIG: { translations: { hello: 'こんにちは' } } };
const source = await readFile(new URL('../frontend/js/modules/utils.js', import.meta.url));
const { t } = await import(`data:text/javascript;base64,${source.toString('base64')}`);

test('translation uses configured text', () => {
  assert.equal(t('hello'), 'こんにちは');
});
test('translation falls back to default or key', () => {
  assert.equal(t('missing', 'Default'), 'Default');
  assert.equal(t('missing'), 'missing');
});
