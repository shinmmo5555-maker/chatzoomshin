<?php
/**
 * Shin Chat v2 (GitHub-ready)
 * Features:
 * - Register / Login (account system)
 * - Private chat (1-1)
 * - Group chat (create group)
 * - Send text + images
 * - Cute pink "Shin" UI
 * - JSON storage (no database needed)
 *
 * HOW TO USE:
 * 1. Upload to GitHub repo
 * 2. Run locally: php -S localhost:8000
 * 3. Deploy to hosting (PHP supported)
 */

session_start();

$base = __DIR__ . '/data';
$uploadDir = __DIR__ . '/uploads';

@mkdir($base);
@mkdir($uploadDir);

$usersFile = "$base/users.json";
$messagesFile = "$base/messages.json";
$groupsFile = "$base/groups.json";

foreach ([$usersFile,$messagesFile,$groupsFile] as $f) {
    if (!file_exists($f)) file_put_contents($f, json_encode([]));
}

function read_json($f){ return json_decode(file_get_contents($f),true) ?: []; }
function write_json($f,$d){ file_put_contents($f,json_encode($d,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)); }
function clean($t){ return htmlspecialchars(trim($t)); }

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// REGISTER
if ($action=='register'){
    $users = read_json($usersFile);
    $u = clean($_POST['username']);
    $p = password_hash($_POST['password'],PASSWORD_DEFAULT);

    if(isset($users[$u])) die('User đã tồn tại');

    $users[$u] = ['password'=>$p];
    write_json($usersFile,$users);
    $_SESSION['user']=$u;
    header('Location:index.php'); exit;
}

// LOGIN
if ($action=='login'){
    $users = read_json($usersFile);
    $u = clean($_POST['username']);
    $p = $_POST['password'];

    if(isset($users[$u]) && password_verify($p,$users[$u]['password'])){
        $_SESSION['user']=$u;
        header('Location:index.php'); exit;
    } else die('Sai tài khoản');
}

// LOGOUT
if ($action=='logout'){ session_destroy(); header('Location:index.php'); exit; }

$user = $_SESSION['user'] ?? '';

// SEND MESSAGE
if ($action=='send' && $user){
    $msgs = read_json($messagesFile);
    $to = $_POST['to'];
    $text = clean($_POST['text']);
    $img='';

    if(!empty($_FILES['img']['name'])){
        $name = time().'_'.$_FILES['img']['name'];
        move_uploaded_file($_FILES['img']['tmp_name'],$uploadDir.'/'.$name);
        $img='uploads/'.$name;
    }

    $msgs[]=[
        'from'=>$user,
        'to'=>$to,
        'text'=>$text,
        'img'=>$img,
        'time'=>time()
    ];

    write_json($messagesFile,$msgs);
    header('Location:index.php?chat='.$to); exit;
}

// CREATE GROUP
if ($action=='create_group' && $user){
    $groups = read_json($groupsFile);
    $name = clean($_POST['group']);
    $id = 'g'.time();

    $groups[$id]=[
        'name'=>$name,
        'members'=>[$user]
    ];

    write_json($groupsFile,$groups);
    header('Location:index.php?chat='.$id); exit;
}

// JOIN GROUP
if ($action=='join_group' && $user){
    $groups = read_json($groupsFile);
    $id = $_GET['id'];

    if(!in_array($user,$groups[$id]['members'])){
        $groups[$id]['members'][]=$user;
        write_json($groupsFile,$groups);
    }

    header('Location:index.php?chat='.$id); exit;
}

$users = read_json($usersFile);
$groups = read_json($groupsFile);
$msgs = read_json($messagesFile);
$chat = $_GET['chat'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Shin Chat</title>
<style>
body{font-family:sans-serif;background:#ffe6f0}
.box{background:#fff;padding:15px;border-radius:15px;margin:10px}
input,button{padding:10px;border-radius:10px;border:1px solid #ccc}
button{background:pink;color:#fff;border:0}
</style>
</head>
<body>

<?php if(!$user): ?>
<div class="box">
<h2>Login</h2>
<form method="post">
<input name="username" placeholder="user"><br>
<input name="password" type="password"><br>
<button name="action" value="login">Login</button>
<button name="action" value="register">Register</button>
</form>
</div>
<?php else: ?>

<div class="box">
Xin chào <?= $user ?> | <a href="?action=logout">Logout</a>
</div>

<div class="box">
<h3>Users</h3>
<?php foreach($users as $u=>$_): if($u!=$user): ?>
<a href="?chat=<?= $u ?>">Chat <?= $u ?></a><br>
<?php endif; endforeach; ?>
</div>

<div class="box">
<h3>Groups</h3>
<form method="post">
<input name="group" placeholder="Tên nhóm">
<button name="action" value="create_group">Tạo</button>
</form>

<?php foreach($groups as $id=>$g): ?>
<div>
<?= $g['name'] ?>
<a href="?action=join_group&id=<?= $id ?>">Join</a>
<a href="?chat=<?= $id ?>">Chat</a>
</div>
<?php endforeach; ?>
</div>

<?php if($chat): ?>
<div class="box">
<h3>Chat với <?= $chat ?></h3>

<?php foreach($msgs as $m):
if($m['to']==$chat || ($m['from']==$chat && $m['to']==$user)):
?>
<div>
<b><?= $m['from'] ?>:</b> <?= $m['text'] ?>
<?php if($m['img']): ?><br><img src="<?= $m['img'] ?>" width="100"><?php endif; ?>
</div>
<?php endif; endforeach; ?>

<form method="post" enctype="multipart/form-data">
<input type="hidden" name="to" value="<?= $chat ?>">
<input name="text" placeholder="Nhắn tin">
<input type="file" name="img">
<button name="action" value="send">Gửi</button>
</form>

</div>
<?php endif; ?>

<?php endif; ?>

</body>
</html>
