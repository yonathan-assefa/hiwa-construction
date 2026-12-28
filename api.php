<?php
ini_set('display_errors','0');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS'])]); session_start();
header('Content-Type: application/json'); header('Cache-Control: no-store');
function out($d){echo json_encode($d);exit;} function fail($m){http_response_code(400);out(['error'=>$m]);}
$up=__DIR__.'/uploads'; $data=__DIR__.'/data';
foreach([$up,$data] as $d) if(!is_dir($d)) mkdir($d,0755,true);
if(!file_exists("$data/.htaccess")) file_put_contents("$data/.htaccess","Require all denied\n");
if(!file_exists("$up/.htaccess")) file_put_contents("$up/.htaccess","<FilesMatch \"\\.(php|phtml|phar)$\">\nRequire all denied\n</FilesMatch>\nOptions -Indexes\n");
$db=new PDO("sqlite:$data/site.sqlite"); $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
function q($s,$a=[]){global $db;$x=$db->prepare($s);$x->execute($a);return $x;}
$db->exec('create table if not exists admin(id integer primary key,email text,hash text);create table if not exists settings(k text primary key,v text)');
if(!q("select 1 from sqlite_master where name='projects'")->fetch()){
  $db->beginTransaction();
  $db->exec("create table projects(id integer primary key,sort int,title text,location text,category text,status text,description text default '',media text default '[]')");
  foreach(require 'seed.php' as $r) q('insert into projects(sort,title,location,category,status) values(?,?,?,?,?)',$r);
  $db->commit();
}
$admin=q('select * from admin')->fetch(); $in=!empty($_SESSION['admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){
  $p=q('select * from projects order by sort,id')->fetchAll(PDO::FETCH_ASSOC);
  foreach($p as &$r) $r['media']=json_decode($r['media']);
  out(['projects'=>$p,'logo'=>q("select v from settings where k='logo'")->fetchColumn()?:null,'admin'=>$in,'faces'=>(object)q("select substr(k,6),v from settings where k like 'face:%'")->fetchAll(PDO::FETCH_KEY_PAIR),'setup'=>!$admin]);
}
if(($_SERVER['HTTP_X_HIWA']??'')!=='1') fail('Request refused.');
$a=$_POST['action']??''; $t=fn($k)=>trim($_POST[$k]??'');
if($a==='setup'){
  $key=require 'setup-key.php';
  if($admin) fail('An admin already exists.');
  if($key==='CHANGE-ME'||!hash_equals($key,$t('key'))) fail('Wrong setup key. Edit setup-key.php first.');
  if(strlen($_POST['password']??'')<10) fail('Use at least 10 characters.');
  q('insert into admin values(1,?,?)',[$t('email'),password_hash($_POST['password'],PASSWORD_DEFAULT)]);
  $_SESSION['admin']=1; out(['ok'=>1]);
}
if($a==='login'){
  if(!$admin||strcasecmp($t('email'),$admin['email'])||!password_verify($_POST['password']??'',$admin['hash'])){sleep(2);fail('Wrong email or password.');}
  session_regenerate_id(true); $_SESSION['admin']=1; out(['ok'=>1]);
}
if($a==='logout'){session_destroy();out(['ok'=>1]);}
if(!$in) fail($_POST?'Please log in again.':'The upload is too large.');
function store($tmp,$err){
  global $up;
  if($err) fail('A file failed to upload. It may be too large.');
  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','video/mp4'=>'mp4','video/webm'=>'webm','video/quicktime'=>'mov'][mime_content_type($tmp)]??null;
  if(!$ext) fail('Only JPG, PNG, WebP, MP4, WebM or MOV files.');
  $n=bin2hex(random_bytes(8)).".$ext"; if(!move_uploaded_file($tmp,"$up/$n")) fail('Could not save the file.'); return $n;
}
function drop($names){global $up;foreach($names as $n) @unlink("$up/".basename($n));}
if($a==='password'){
  if(strlen($_POST['password']??'')<10) fail('Use at least 10 characters.');
  q('update admin set hash=?',[password_hash($_POST['password'],PASSWORD_DEFAULT)]); out(['ok'=>1]);
}
if($a==='logo'){
  $n=store($_FILES['logo']['tmp_name']??'',$_FILES['logo']['error']??4);
  $old=q("select v from settings where k='logo'")->fetchColumn(); if($old) drop([$old]);
  q("replace into settings values('logo',?)",[$n]); out(['ok'=>1]);
}
if($a==='face'){
  $k='face:'.$t('name'); if($k==='face:') fail('Pick a team member.');
  $n=store($_FILES['photo']['tmp_name']??'',$_FILES['photo']['error']??4);
  $old=q('select v from settings where k=?',[$k])->fetchColumn(); if($old) drop([$old]);
  q('replace into settings values(?,?)',[$k,$n]); out(['ok'=>1]);
}
$id=(int)($_POST['id']??0);
$row=q('select * from projects where id=?',[$id])->fetch();
$old=$row?json_decode($row['media']):[];
if($a==='delete'){q('delete from projects where id=?',[$id]);drop($old);out(['ok'=>1]);}
if($a==='move'){
  $ids=q('select id from projects order by sort,id')->fetchAll(PDO::FETCH_COLUMN);
  $i=array_search($id,$ids); $j=$i+(int)$_POST['dir'];
  if($i!==false&&isset($ids[$j])){[$ids[$i],$ids[$j]]=[$ids[$j],$ids[$i]];foreach($ids as $s=>$x) q('update projects set sort=? where id=?',[$s,$x]);}
  out(['ok'=>1]);
}
if($a==='save'){
  $v=[$t('title'),$t('location'),$t('category'),$t('status')];
  if(in_array('',$v)) fail('Fill in the name and location.');
  $media=array_values(array_intersect(json_decode($_POST['keep']??'[]')?:[],$old));
  foreach($_FILES['files']['tmp_name']??[] as $i=>$tmp) $media[]=store($tmp,$_FILES['files']['error'][$i]);
  $v[]=$t('description'); $v[]=json_encode($media);
  if($row) q('update projects set title=?,location=?,category=?,status=?,description=?,media=? where id=?',[...$v,$id]);
  else q('insert into projects(title,location,category,status,description,media,sort) values(?,?,?,?,?,?,(select coalesce(min(sort),0)-1 from projects))',$v);
  drop(array_diff($old,$media)); out(['ok'=>1]);
}
fail('Unknown action.');
