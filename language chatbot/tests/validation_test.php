<?php
declare(strict_types=1);
require __DIR__ . '/../middleware/validationMiddleware.php';
require __DIR__ . '/../models/User.php';

$count = 0;
function check(bool $condition, string $label): void {
    global $count;
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
    $count++;
    echo "PASS: $label\n";
}
$valid = ['name'=>'Test Student','email'=>'student@example.test','password'=>'Example123', 'confirmPassword'=>'Example123','role'=>'student'];
check(ValidationMiddleware::signup($valid) === [], 'Valid signup');
check(ValidationMiddleware::signup(array_replace($valid, ['role'=>'tutor'])) === [], 'Tutor signup');
check(isset(ValidationMiddleware::signup(array_replace($valid, ['email'=>'bad']))['email']), 'Invalid email');
check(isset(ValidationMiddleware::signup(array_replace($valid, ['name'=>' ']))['name']), 'Blank name');
check(isset(ValidationMiddleware::signup(array_replace($valid, ['password'=>'123']))['password']), 'Short password');
check(isset(ValidationMiddleware::signup(array_replace($valid, ['confirmPassword'=>'different']))['confirmPassword']), 'Password mismatch');
check(isset(ValidationMiddleware::signup(array_replace($valid, ['role'=>'admin']))['role']), 'Admin signup forbidden');
check(!ValidationMiddleware::validPassword(str_repeat('x', 73)), 'Bcrypt byte limit');
check(!ValidationMiddleware::validPassword("example\0password"), 'Null byte rejected');
$p = ['name'=>'New Name','preferredLanguage'=>'French','learningGoal'=>'Grammar'];
check(ValidationMiddleware::profile($p) === [], 'Valid profile');
check(isset(ValidationMiddleware::profile(array_replace($p, ['preferredLanguage'=>'Unknown']))['preferredLanguage']), 'Invalid language');
check(isset(ValidationMiddleware::profile(array_replace($p, ['learningGoal'=>'Unknown']))['learningGoal']), 'Invalid learning goal');
check(isset(ValidationMiddleware::profile($p + ['role'=>'admin'])['fields']), 'Role tampering rejected');
check(isset(ValidationMiddleware::profile($p + ['email'=>'new@example.test'])['fields']), 'Email tampering rejected');
check(isset(ValidationMiddleware::profile($p + ['id'=>99])['fields']), 'User ID tampering rejected');
$hash = password_hash('Example123', PASSWORD_DEFAULT);
check($hash !== 'Example123' && password_verify('Example123', $hash) && !password_verify('Wrong123', $hash), 'Password hashing and verification');
$public = User::publicData(['id'=>1,'name'=>'Test','email'=>'test@example.test','password_hash'=>$hash,'role'=>'student','preferred_language'=>'English','learning_goal'=>'Conversation']);
check(!array_key_exists('password_hash', $public) && $public['preferredLanguage'] === 'English', 'Public data excludes password hash');
echo "$count checks passed.\n";
