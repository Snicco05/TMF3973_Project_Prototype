const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const {
    validateFullName,
    validateEmail,
    validatePassword,
    validateLoginPassword,
} = require('../public_user/validation.js');

// Full name rules
assert.equal(validateFullName('Emirul Hakim'), '');
assert.equal(validateFullName('Ali'), '');
assert.notEqual(validateFullName(''), '');
assert.notEqual(validateFullName('   '), '');
assert.notEqual(validateFullName('Emir123'), '');
assert.notEqual(validateFullName('Emir@Hakim'), '');
assert.notEqual(validateFullName('Emir  Hakim'), '');
assert.notEqual(validateFullName('A'.repeat(101)), '');

// Email rules
assert.equal(validateEmail('emir@student.unimas.my'), '');
assert.notEqual(validateEmail(''), '');
assert.notEqual(validateEmail('not-an-email'), '');
assert.notEqual(validateEmail('a@b'), '');

// Password rules: 6-8 chars, 1 uppercase, 1 number, 1 special, no spaces
assert.equal(validatePassword('Ab1@xy'), '');
assert.equal(validatePassword('Abcdef1!'), '');
assert.notEqual(validatePassword('Ab1@x'), '');      // 5 chars
assert.notEqual(validatePassword('Abcdef1!x'), '');  // 9 chars
assert.notEqual(validatePassword('ab1@xy'), '');     // no uppercase
assert.notEqual(validatePassword('Abc@xy'), '');     // no digit
assert.notEqual(validatePassword('Ab12xy'), '');     // no special char
assert.notEqual(validatePassword('Ab 1@x'), '');     // space inside
assert.notEqual(validatePassword(' Ab1@x'), '');     // leading space
assert.notEqual(validatePassword('Ab1@x '), '');     // trailing space

// Login password check
assert.equal(validateLoginPassword('x'), '');
assert.notEqual(validateLoginPassword(''), '');

// Verify auth_process.php and db_connect.php security invariants
const authPhp = fs.readFileSync(path.join(__dirname, '..', 'auth', 'auth_process.php'), 'utf8');
assert.match(authPhp, /preg_match\('\/\\s\/', \$password\)/);
assert.match(authPhp, /password_hash\(\$password, PASSWORD_DEFAULT\)/);
assert.match(authPhp, /password_verify\(\$password, \$user\['password_hash'\]\)/);
assert.match(authPhp, /session_regenerate_id\(true\)/);
assert.match(authPhp, /VALUES \(\?, \?, \?, \?\)'\s*\);\s*\$insert->execute\(\[\$fullName, \$email, \$passwordHash, 'member'\]\)/);

const dbPhp = fs.readFileSync(path.join(__dirname, '..', 'backend', 'db_connect.php'), 'utf8');
assert.match(dbPhp, /PDO::ATTR_EMULATE_PREPARES => false/);

console.log('All validation and auth security checks passed.');