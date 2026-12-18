<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$dir = dirname(__DIR__) . '/language chatbot/database/';
$port = (int)(getenv('DB_PORT') ?: 3306);
$db = new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4", getenv('DB_USER') ?: 'root', getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec(str_replace('language_learning','linguaflow_tutor_preview',file_get_contents($dir.'users.sql')));
foreach (['dashboard_database','tutor'] as $name) $db->exec(file_get_contents($dir.$name.'.sql'));
$private = (getenv('LOCALAPPDATA') ?: getenv('HOME')) . '/LinguaFlowTutorPreview';
if (!is_dir($private) && !mkdir($private,0700,true)) throw new RuntimeException('Cannot create private demo directory.');
$file = $private . '/preview-password.txt';
if (!is_file($file) && !file_put_contents($file,bin2hex(random_bytes(8)))) throw new RuntimeException('Cannot save local preview password.');
$pass=trim(file_get_contents($file));
$email="tutor@preview.test";
$db->beginTransaction();
$get=$db->prepare('SELECT id,password_hash FROM users WHERE email=?');
$get->execute([$email]);
$user=$get->fetch(PDO::FETCH_ASSOC);
if ($user && !password_verify($pass,$user['password_hash'])) {
    $email='tutor-'.substr(hash('sha256',$pass),0,10).'@preview.test';
    $get->execute([$email]); $user=$get->fetch(PDO::FETCH_ASSOC);
}
if (!$user) {
    $add=$db->prepare('INSERT INTO users(name,email,password_hash,role,preferred_language) VALUES (?,?,?,?,?)');
    $add->execute(['Demo Tutor',$email,password_hash($pass,PASSWORD_DEFAULT),'tutor','English']);
    $t=(int)$db->lastInsertId();
    foreach ([['Sara','English','Intermediate',75,'When should I use the present perfect?'],['Omar','French','Beginner',30,'How do I practise pronunciation?'],['Nour','Spanish','Advanced',90,'How can I improve my vocabulary?']] as [$name,$lang,$level,$n,$question]) {
        $add->execute([$name,bin2hex(random_bytes(8)).'@preview.test',password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT),'student',$lang]);
        $student=$db->lastInsertId();
        $db->prepare('INSERT INTO tutor_students(tutor_id,student_id,level,progress) VALUES(?,?,?,?)')->execute([$t,$student,$level,$n]);
        $enrollment=$db->lastInsertId();
        $db->prepare('INSERT INTO tutor_posts(enrollment_id,title,message) VALUES(?,?,?)')->execute([$enrollment,$question,'Could you give me an example in '.$lang.'?']);
        if ($name==='Sara') $db->prepare('INSERT INTO tutor_comments(post_id,body) VALUES(?,?)')->execute([$db->lastInsertId(),'Use it for experiences, for example: I have visited Paris.']);
        $db->prepare('INSERT INTO tutor_resources(tutor_id,title,language,type,level,description) VALUES(?,?,?,?,?,?)')->execute([$t,$lang.' practice',$lang,'Exercise',$level,'Write a short dialogue.']);
    }
}
$db->commit();
echo "Local demo only\nEmail: $email\nPassword: $pass\nhttp://127.0.0.1:8076/frontend/Login.html\n";
