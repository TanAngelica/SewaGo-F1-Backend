<?php
session_start();
date_default_timezone_set('Asia/Kuala_Lumpur');
function e($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');}
function field($k){return is_string($_POST[$k]??null)?trim($_POST[$k]):'';}
function go($page){header('Location: ?page='.$page);exit;}
function fail($s){throw new InvalidArgumentException($s);}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$token=$_SESSION['csrf']; $page=$_GET['page']??'home'; $error='';
$locations=['Kuala Lumpur','Selangor','Putrajaya','Negeri Sembilan','Melaka','Johor'];
$banks=['Maybank','CIMB','Public Bank','RHB','Touch n Go'];
try {
$db=new PDO(getenv('SEWAGO_DSN')?:'mysql:host=127.0.0.1;dbname=sewago;charset=utf8mb4',getenv('SEWAGO_DB_USER')?:'root',getenv('SEWAGO_DB_PASS')?:'', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
} catch(Throwable $ex){http_response_code(503);exit('Database unavailable. Check setup instructions.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
try {
if(!hash_equals($token,field('csrf'))) fail('Invalid request. Reload the page.');
if($page==='book'){
$name=field('fullName');$email=field('emailAddress');$phone=field('phoneNumber');$start=field('startDate');$end=field('endDate');$location=field('location');
if(!$name||strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254||!preg_match('/^\+?[0-9 ()-]{7,25}$/',$phone)) fail('Enter a valid name, email and phone number.');
foreach([$start,$end] as $d){$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$d);if(!$dt||$dt->format('Y-m-d')!==$d)fail('Enter valid rental dates.');}
if($start<date('Y-m-d')||$end<$start)fail('Rental dates must be today or later, with end date on or after start date.');
if(!in_array($location,$locations,true))fail('Select a valid location.');
$s=$db->prepare('SELECT * FROM vehicles WHERE id=?');$s->execute([field('vehicle_id')]);$v=$s->fetch();if(!$v)fail('Select a valid vehicle.');
$days=(new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days+1;if($days>365)fail('Maximum rental duration is 365 days.');
$total=$days*$v['price'];$s=$db->prepare('INSERT INTO bookings(vehicle_id,full_name,email,phone,start_date,end_date,location,total) VALUES(?,?,?,?,?,?,?,?)');$s->execute([$v['id'],$name,$email,$phone,$start,$end,$location,$total]);$_SESSION['booking_id']=$db->lastInsertId();go('summary');
} elseif($page==='summary'){
$id=$_SESSION['booking_id']??0;$method=field('bank');if(!in_array($method,$banks,true))fail('Please select a payment method.');
$db->beginTransaction();$s=$db->prepare('SELECT * FROM bookings WHERE id=? FOR UPDATE');$s->execute([$id]);$b=$s->fetch();if(!$b)fail('No booking found.');
if($b['status']==='Pending'){$s=$db->prepare('INSERT INTO payments(booking_id,method,amount,status) VALUES(?,?,?,?)');$s->execute([$id,$method,$b['total'],'Simulated']);$s=$db->prepare('UPDATE bookings SET status=? WHERE id=?');$s->execute(['Confirmed',$id]);}$db->commit();go('summary');
}
} catch(InvalidArgumentException $ex){if($db->inTransaction())$db->rollBack();$error=$ex->getMessage();}catch(Throwable $ex){if($db->inTransaction())$db->rollBack();$error='Unable to save data. Please try again.';}
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>SewaGo - Vehicle Rental</title><link rel="stylesheet" href="style.css"></head><body><header><nav><a href="?">SewaGo</a><a href="?">Home</a><a href="?page=about">About Us</a><a href="?page=book">Contact / Book</a><a href="?page=summary">Booking Summary</a></nav></header><main><p role="alert"><?=e($error)?></p>
<?php if($page==='home'):
$model=is_string($_GET['model']??null)?$_GET['model']:'';$type=is_string($_GET['type']??null)?$_GET['type']:'';$min=$_GET['min']??'';$max=$_GET['max']??'';$args=['%'.$model.'%'];$sql='SELECT * FROM vehicles WHERE model LIKE ?';
if($type!==''){$sql.=' AND type=?';$args[]=$type;}
$valid=($min===''||is_numeric($min)&&$min>=0)&&($max===''||is_numeric($max)&&$max>=0)&&($min===''||$max===''||$min<=$max);
if($valid){if($min!==''){$sql.=' AND price>=?';$args[]=$min;}if($max!==''){$sql.=' AND price<=?';$args[]=$max;}$s=$db->prepare($sql.' ORDER BY id');$s->execute($args);$cars=$s->fetchAll();}else{$cars=[];}
?>
<section><h1>SewaGo</h1><h2>Every vehicle imaginable, at your demand.</h2><p>Drive your next chapter.</p></section><section id="filter"><h2>Find a Vehicle</h2><form method="get" id="filterForm"><p>Vehicle Model<input name="model" value="<?=e($model)?>"></p><p>Vehicle Type<select name="type"><option value="">All Types</option><?php foreach($db->query('SELECT DISTINCT type FROM vehicles ORDER BY type') as $t):?><option <?= $type===$t['type']?'selected':''?>><?=e($t['type'])?></option><?php endforeach;?></select></p><p><label>Min Price (RM/day)</label><input type="number" name="min" min="0" value="<?=e(is_scalar($min)?$min:'')?>"><label>Max Price (RM/day)</label><input type="number" name="max" min="0" value="<?=e(is_scalar($max)?$max:'')?>"></p><button>Search</button><a href="?">Clear Filters</a></form><p><?= $valid?count($cars).' vehicles shown':'Enter a valid price range.'?></p></section><section id="catalogue"><h2>Catalogue</h2><?php foreach($cars as $v):?><article class="vehicle"><?php if(is_file(__DIR__.'/'.basename($v['image']))):?><img src="<?=e(basename($v['image']))?>" alt="<?=e($v['model'])?>"><?php endif;?><h3><?=e($v['model'])?></h3><p>Type: <?=e($v['type'])?></p><p>Transmission: <?=e($v['transmission'])?></p><p>Capacity: <?=e($v['capacity'])?></p><p>Fuel: <?=e($v['fuel'])?></p><h3>RM <?=e($v['price'])?>/Day</h3><a href="?page=book&amp;vehicle=<?=e($v['id'])?>">Book Now</a></article><?php endforeach;?><?php if(!$cars):?><p>No vehicles match your search.</p><?php endif;?></section>
<?php elseif($page==='about'):?><section><h2>More Than Just a Rental.</h2><p>At SewaGo, your trust and satisfaction is our highest priority. Every vehicle rental is made to be simple and reliable.</p></section>
<?php elseif($page==='book'):?><section id="contactform"><h2>Book a Vehicle</h2><form method="post" action="?page=book"><input type="hidden" name="csrf" value="<?=e($token)?>"><p>Full Name: <input name="fullName" required value="<?=e(field('fullName'))?>"></p><p>Email Address: <input type="email" name="emailAddress" required value="<?=e(field('emailAddress'))?>"></p><p>Phone Number: <input type="tel" name="phoneNumber" required value="<?=e(field('phoneNumber'))?>"></p><p>Vehicle: <select name="vehicle_id" required><?php foreach($db->query('SELECT * FROM vehicles ORDER BY model') as $v):?><option value="<?=e($v['id'])?>" <?= (string)$v['id']===(field('vehicle_id')?:($_GET['vehicle']??''))?'selected':''?>><?=e($v['model'].' - '.$v['type'].' - RM '.$v['price'])?></option><?php endforeach;?></select></p><p>Start Date: <input type="date" name="startDate" required value="<?=e(field('startDate'))?>"></p><p>End Date: <input type="date" name="endDate" required value="<?=e(field('endDate'))?>"></p><p>Location: <select name="location"><?php foreach($locations as $l):?><option <?=field('location')===$l?'selected':''?>><?=e($l)?></option><?php endforeach;?></select></p><button>Book Now</button></form></section>
<?php elseif($page==='summary'):$s=$db->prepare('SELECT b.*,v.model,v.type,p.method FROM bookings b JOIN vehicles v ON v.id=b.vehicle_id LEFT JOIN payments p ON p.booking_id=b.id WHERE b.id=?');$s->execute([$_SESSION['booking_id']??0]);$b=$s->fetch();?><section><h2>Booking Summary</h2><?php if(!$b):?><p>No booking in this session.</p><?php else:?><?php foreach(['id'=>'Booking ID','full_name'=>'Full Name','email'=>'Email','phone'=>'Phone','model'=>'Vehicle Model','type'=>'Vehicle Type','start_date'=>'Start Date','end_date'=>'End Date','location'=>'Location','total'=>'Total (RM)','status'=>'Status','method'=>'Payment Method'] as $k=>$label):?><p><?=e($label)?>: <?=e($b[$k]??'Not selected')?></p><?php endforeach;?><?php if($b['status']==='Pending'):?><form method="post" action="?page=summary" onsubmit="return confirm('Confirm simulated payment? No money will be charged.')"><input type="hidden" name="csrf" value="<?=e($token)?>"><h3>Payment Method (Simulation)</h3><?php foreach($banks as $bank):?><p><label><input type="radio" name="bank" value="<?=e($bank)?>" required> <?=e($bank)?></label></p><?php endforeach;?><button>Proceed to Payment</button></form><?php else:?><p>Booking confirmed! Payment simulated; no money charged.</p><?php endif;?><?php endif;?></section><?php endif;?></main><footer><p>Drive your next chapter. &copy; SewaGo.</p></footer></body></html>
