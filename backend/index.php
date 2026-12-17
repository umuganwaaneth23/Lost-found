<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = preg_replace('#^/Lost-found/backend(?:/api\.php|/api|/index\.php)?#i', '', $path);
$path = preg_replace('#^/backend(?:/api\.php|/api|/index\.php)?#i', '', $path);
$path = preg_replace('#^/api#i', '', $path);
$path = '/' . trim($path, '/');
$input = inputJson();
$pdo = db();

function itemFieldsValid(array $input): ?string {
    $error = validateRequired($input, ['item_name','category','description','location','item_date']);
    if ($error) return $error;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$input['item_date'])) return 'item_date must use YYYY-MM-DD format.';
    [$year, $month, $day] = array_map('intval', explode('-', (string)$input['item_date']));
    if (!checkdate($month, $day, $year)) return 'item_date must be a valid calendar date.';
    return null;
}

function calculateMatchScore(array $lost, array $found): float {
    $name = similarTextScore((string)$lost['item_name'], (string)$found['item_name']);
    $category = strcasecmp(trim((string)$lost['category']), trim((string)$found['category'])) === 0 ? 100 : 0;
    $description = similarTextScore((string)$lost['description'], (string)$found['description']);
    $location = similarTextScore((string)$lost['location'], (string)$found['location']);
    $days = abs((strtotime($lost['item_date']) - strtotime($found['item_date'])) / 86400);
    $date = $days <= 7 ? 100 - ($days * 10) : 0;
    return round($category * .25 + $name * .25 + $description * .25 + $location * .15 + $date * .10, 2);
}

function similarTextScore(string $a, string $b): float {
    $a = mb_strtolower(trim($a)); $b = mb_strtolower(trim($b));
    if ($a === '' || $b === '') return 0;
    if ($a === $b) return 100;
    similar_text($a, $b, $percent);
    return (float)$percent;
}

function createPossibleMatches(PDO $pdo, array $item): void {
    $opposite = $item['report_type'] === 'LOST' ? 'FOUND' : 'LOST';
    $lostId = $item['report_type'] === 'LOST' ? (int)$item['item_id'] : null;
    $foundId = $item['report_type'] === 'FOUND' ? (int)$item['item_id'] : null;
    $stmt = $pdo->prepare('SELECT * FROM items WHERE report_type=? AND status IN (\'OPEN\',\'MATCHED\')');
    $stmt->execute([$opposite]);
    foreach ($stmt->fetchAll() as $other) {
        $lost = $item['report_type'] === 'LOST' ? $item : $other;
        $found = $item['report_type'] === 'FOUND' ? $item : $other;
        $score = calculateMatchScore($lost, $found);
        if ($score < 60) continue;
        $lostId = (int)$lost['item_id']; $foundId = (int)$found['item_id'];
        $insert = $pdo->prepare('INSERT IGNORE INTO matches (lost_item_id,found_item_id,match_score) VALUES (?,?,?)');
        $insert->execute([$lostId,$foundId,$score]);
        if ($insert->rowCount() > 0) {
            $notifyUser = (int)$lost['user_id'];
            notify($pdo,$notifyUser,'Possible match found','A found report may match your lost item. Review the match for confirmation.');
            $pdo->prepare('UPDATE items SET status=\'MATCHED\' WHERE item_id IN (?,?)')->execute([$lostId,$foundId]);
        }
    }
}

try {
    if ($method === 'GET' && $path === '/health') {
        jsonResponse(200, [
            'success' => true,
            'status' => 'operational',
            'service' => 'ClaimBack API',
            'database' => 'connected',
            'timestamp' => gmdate('c'),
        ]);
    }

    if ($method === 'POST' && $path === '/auth/register') {
        $error = validateRequired($input,['full_name','email','phone','password','role']);
        if ($error) jsonResponse(422,['success'=>false,'message'=>$error]);
        if (!in_array($input['role'],['FINDER','NORMAL_USER'],true)) jsonResponse(422,['success'=>false,'message'=>'Public registration allows FINDER or NORMAL_USER only.']);
        if (!filter_var($input['email'],FILTER_VALIDATE_EMAIL)) jsonResponse(422,['success'=>false,'message'=>'A valid email address is required.']);
        if (strlen((string)$input['password']) < 8) jsonResponse(422,['success'=>false,'message'=>'Password must be at least 8 characters.']);
        $email = strtolower(trim((string)$input['email']));
        $check = $pdo->prepare('SELECT 1 FROM users WHERE email=?'); $check->execute([$email]);
        if ($check->fetch()) jsonResponse(409,['success'=>false,'message'=>'Email is already registered.']);
        $status = $input['role'] === 'FINDER' ? 'PENDING' : 'ACTIVE';
        $stmt = $pdo->prepare('INSERT INTO users(full_name,email,phone,password,role,account_status) VALUES(?,?,?,?,?,?)');
        $stmt->execute([trim($input['full_name']),$email,trim($input['phone']),password_hash((string)$input['password'],PASSWORD_DEFAULT),$input['role'],$status]);
        $id=(int)$pdo->lastInsertId();
        logActivity($pdo,$id,'USER_REGISTERED',"Registered as {$input['role']}.");
        jsonResponse(201,['success'=>true,'message'=>$status==='PENDING'?'Registration successful. Waiting for administrator approval.':'Account created successfully.','data'=>['user_id'=>$id,'role'=>$input['role'],'account_status'=>$status]]);
    }
    if ($method === 'POST' && $path === '/auth/login') {
        $error=validateRequired($input,['email','password']); if($error) jsonResponse(422,['success'=>false,'message'=>$error]);
        $stmt=$pdo->prepare('SELECT * FROM users WHERE email=?'); $stmt->execute([strtolower(trim((string)$input['email']))]); $loginUser=$stmt->fetch();
        if(!$loginUser || !password_verify((string)$input['password'],$loginUser['password'])) jsonResponse(401,['success'=>false,'message'=>'Invalid email or password.']);
        if($loginUser['account_status']==='PENDING') jsonResponse(403,['success'=>false,'message'=>'Your account is waiting for administrator approval.']);
        if($loginUser['account_status']==='REJECTED') jsonResponse(403,['success'=>false,'message'=>'Your registration was rejected.']);
        if($loginUser['account_status']==='SUSPENDED') jsonResponse(403,['success'=>false,'message'=>'Your account is suspended.']);
        logActivity($pdo,(int)$loginUser['user_id'],'USER_LOGIN','Logged in successfully.');
        jsonResponse(200,['success'=>true,'message'=>'Login successful.','data'=>['token'=>createToken($loginUser),'token_type'=>'Bearer','expires_in'=>86400,'user'=>['user_id'=>$loginUser['user_id'],'full_name'=>$loginUser['full_name'],'email'=>$loginUser['email'],'role'=>$loginUser['role'],'account_status'=>$loginUser['account_status']]]]);
    }

    $user=authenticate();
    if($method==='POST' && $path==='/auth/logout') jsonResponse(200,['success'=>true,'message'=>'Logout successful. Discard the bearer token.']);
    if($method==='GET' && $path==='/auth/profile') jsonResponse(200,['success'=>true,'data'=>['user_id'=>$user['user_id'],'full_name'=>$user['full_name'],'email'=>$user['email'],'phone'=>$user['phone'],'role'=>$user['role'],'account_status'=>$user['account_status']]]);
    if($method==='PUT' && $path==='/auth/profile') {
        $error=validateRequired($input,['full_name','phone']); if($error) jsonResponse(422,['success'=>false,'message'=>$error]);
        $stmt=$pdo->prepare('UPDATE users SET full_name=?,phone=? WHERE user_id=?'); $stmt->execute([trim($input['full_name']),trim($input['phone']),$user['user_id']]);
        logActivity($pdo,(int)$user['user_id'],'PROFILE_UPDATED','Updated profile information.');
        jsonResponse(200,['success'=>true,'message'=>'Profile updated successfully.']);
    }
    if($method==='POST' && $path==='/uploads/image') {
        requireActive($user);
        if(!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) jsonResponse(422,['success'=>false,'message'=>'An image file is required.']);
        $file=$_FILES['image'];
        if((int)$file['size'] > 5*1024*1024) jsonResponse(422,['success'=>false,'message'=>'Image size must not exceed 5 MB.']);
        $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $finfo=new finfo(FILEINFO_MIME_TYPE);
        $mime=$finfo->file($file['tmp_name']);
        if(!isset($allowed[$mime])) jsonResponse(422,['success'=>false,'message'=>'Only JPEG, PNG and WebP images are allowed.']);
        $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime];
        $target=__DIR__.'/uploads/'.$name;
        if(!move_uploaded_file($file['tmp_name'],$target)) jsonResponse(500,['success'=>false,'message'=>'The image could not be stored.']);
        logActivity($pdo,(int)$user['user_id'],'IMAGE_UPLOADED','Uploaded an item image.');
        jsonResponse(201,['success'=>true,'message'=>'Image uploaded successfully.','data'=>['image_path'=>'/Lost-found/backend/uploads/'.$name]]);
    }

    if(str_starts_with($path,'/admin')) {
        requireRole($user,['ADMIN']); requireActive($user);
        if($method==='GET' && $path=='/admin/dashboard') {
            $stats=[];
            foreach(['users','items','matches','notifications','activity_logs','admin_actions'] as $table) $stats[$table]=(int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            jsonResponse(200,['success'=>true,'data'=>$stats]);
        }
        if($method==='GET' && $path=='/admin/users') jsonResponse(200,['success'=>true,'users'=>$pdo->query('SELECT user_id,full_name,email,phone,role,account_status,created_at,updated_at FROM users ORDER BY created_at DESC')->fetchAll()]);
        if($method==='GET' && $path=='/admin/finders/pending') jsonResponse(200,['success'=>true,'finders'=>$pdo->query("SELECT user_id,full_name,email,phone,created_at FROM users WHERE role='FINDER' AND account_status='PENDING' ORDER BY created_at DESC")->fetchAll()]);
        if(preg_match('#^/admin/finders/(\d+)/(approve|reject)$#',$path,$m) && $method==='PATCH') {
            $id=(int)$m[1]; $status=$m[2]==='approve'?'ACTIVE':'REJECTED';
            $stmt=$pdo->prepare("SELECT * FROM users WHERE user_id=? AND role='FINDER'"); $stmt->execute([$id]); if(!$stmt->fetch()) jsonResponse(404,['success'=>false,'message'=>'Finder account not found.']);
            $pdo->prepare('UPDATE users SET account_status=? WHERE user_id=?')->execute([$status,$id]);
            $pdo->prepare('INSERT INTO admin_actions(admin_id,target_user_id,action_type,reason) VALUES(?,?,?,?)')->execute([$user['user_id'],$id,$status==='ACTIVE'?'APPROVE_FINDER':'REJECT_FINDER',trim((string)($input['reason']??'Administrator decision'))]);
            notify($pdo,$id,'Finder registration '.$status,$status==='ACTIVE'?'Your Finder account has been approved.':'Your Finder registration was rejected.');
            logActivity($pdo,(int)$user['user_id'],'FINDER_DECISION',"Set Finder $id status to $status.");
            jsonResponse(200,['success'=>true,'message'=>'Finder account '.($status==='ACTIVE'?'approved':'rejected').' successfully.','data'=>['user_id'=>$id,'account_status'=>$status]]);
        }
        if(preg_match('#^/admin/users/(\d+)/status$#',$path,$m) && $method==='PATCH') {
            if(!isset($input['status']) || !in_array($input['status'],['ACTIVE','SUSPENDED','REJECTED'],true)) jsonResponse(422,['success'=>false,'message'=>'Status must be ACTIVE, SUSPENDED or REJECTED.']);
            $pdo->prepare('UPDATE users SET account_status=? WHERE user_id=?')->execute([$input['status'],(int)$m[1]]);
            logActivity($pdo,(int)$user['user_id'],'USER_STATUS_CHANGED',"Changed user {$m[1]} status to {$input['status']}.");
            jsonResponse(200,['success'=>true,'message'=>'User status updated.','data'=>['user_id'=>(int)$m[1],'account_status'=>$input['status']]]);
        }
        if($method==='GET' && $path=='/admin/items') jsonResponse(200,['success'=>true,'items'=>$pdo->query('SELECT i.*,u.full_name,u.email FROM items i JOIN users u ON u.user_id=i.user_id ORDER BY i.created_at DESC')->fetchAll()]);
        if(preg_match('#^/admin/items/(\d+)$#',$path,$m) && $method==='DELETE') {
            $pdo->prepare('UPDATE items SET status=? WHERE item_id=?')->execute(['CLOSED',(int)$m[1]]);
            logActivity($pdo,(int)$user['user_id'],'ITEM_REMOVED',"Closed inappropriate item {$m[1]}.");
            jsonResponse(200,['success'=>true,'message'=>'Report removed successfully.']);
        }
        if($method==='GET' && $path=='/admin/matches') jsonResponse(200,['success'=>true,'matches'=>$pdo->query('SELECT ma.*,l.item_name lost_item_name,f.item_name found_item_name FROM matches ma JOIN items l ON l.item_id=ma.lost_item_id JOIN items f ON f.item_id=ma.found_item_id ORDER BY ma.created_at DESC')->fetchAll()]);
        if(preg_match('#^/admin/matches/(\d+)/review$#',$path,$m) && $method==='PATCH') {
            if(!isset($input['status']) || !in_array($input['status'],['REVIEWED','APPROVED','REJECTED'],true)) jsonResponse(422,['success'=>false,'message'=>'Status must be REVIEWED, APPROVED or REJECTED.']);
            $pdo->prepare('UPDATE matches SET admin_status=? WHERE match_id=?')->execute([$input['status'],(int)$m[1]]);
            logActivity($pdo,(int)$user['user_id'],'MATCH_REVIEWED',"Reviewed match {$m[1]} as {$input['status']}.");
            jsonResponse(200,['success'=>true,'message'=>'Match reviewed successfully.','data'=>['match_id'=>(int)$m[1],'admin_status'=>$input['status']]]);
        }
        if($method==='GET' && $path=='/admin/activity-logs') jsonResponse(200,['success'=>true,'logs'=>$pdo->query('SELECT l.*,u.full_name FROM activity_logs l LEFT JOIN users u ON u.user_id=l.user_id ORDER BY l.created_at DESC LIMIT 500')->fetchAll()]);
        if($method==='GET' && $path=='/admin/reports') {
            $data=['pending_finders'=>(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='FINDER' AND account_status='PENDING'")->fetchColumn(),'open_lost_items'=>(int)$pdo->query("SELECT COUNT(*) FROM items WHERE report_type='LOST' AND status='OPEN'")->fetchColumn(),'open_found_items'=>(int)$pdo->query("SELECT COUNT(*) FROM items WHERE report_type='FOUND' AND status='OPEN'")->fetchColumn(),'confirmed_matches'=>(int)$pdo->query("SELECT COUNT(*) FROM matches WHERE finder_response='CONFIRMED'")->fetchColumn()];
            jsonResponse(200,['success'=>true,'data'=>$data]);
        }
        if($method==='GET' && $path=='/admin/actions') jsonResponse(200,['success'=>true,'actions'=>$pdo->query('SELECT a.*,u.full_name AS admin_name FROM admin_actions a JOIN users u ON u.user_id=a.admin_id ORDER BY a.created_at DESC')->fetchAll()]);
    }

    if(str_starts_with($path,'/finder')) {
        requireRole($user,['FINDER']); requireActive($user);
        if($method==='POST' && $path=='/finder/lost-items') {
            $error=itemFieldsValid($input); if($error) jsonResponse(422,['success'=>false,'message'=>$error]);
            $stmt=$pdo->prepare('INSERT INTO items(user_id,item_name,category,report_type,description,location,item_date,image_path,status) VALUES(?,?,?,?,?,?,?,?,\'OPEN\')');
            $stmt->execute([$user['user_id'],trim($input['item_name']),trim($input['category']),'LOST',trim($input['description']),trim($input['location']),$input['item_date'],isset($input['image_path'])?(string)$input['image_path']:null]);
            $id=(int)$pdo->lastInsertId();
            $item=$pdo->prepare('SELECT * FROM items WHERE item_id=?'); $item->execute([$id]); $saved=$item->fetch();
            createPossibleMatches($pdo,$saved);
            logActivity($pdo,(int)$user['user_id'],'LOST_ITEM_REPORTED',"Reported lost item $id.");
            jsonResponse(201,['success'=>true,'message'=>'Lost item reported successfully.','data'=>['item_id'=>$id,'report_type'=>'LOST','status'=>'OPEN']]);
        }
        if($method==='GET' && $path=='/finder/lost-items') jsonResponse(200,['success'=>true,'items'=>$pdo->query('SELECT * FROM items WHERE report_type=\'LOST\' AND user_id='.$pdo->quote((string)$user['user_id']))->fetchAll()]);
        if(preg_match('#^/finder/lost-items/(\d+)$#',$path,$m)) {
            $stmt=$pdo->prepare('SELECT * FROM items WHERE item_id=? AND user_id=? AND report_type=\'LOST\''); $stmt->execute([(int)$m[1],$user['user_id']]); $item=$stmt->fetch();
            if(!$item) jsonResponse(404,['success'=>false,'message'=>'Lost-item report not found.']);
            if($method==='GET') jsonResponse(200,['success'=>true,'data'=>$item]);
            if($method==='PUT') {
                $error=itemFieldsValid($input); if($error) jsonResponse(422,['success'=>false,'message'=>$error]);
                $pdo->prepare('UPDATE items SET item_name=?,category=?,description=?,location=?,item_date=? WHERE item_id=?')->execute([trim($input['item_name']),trim($input['category']),trim($input['description']),trim($input['location']),$input['item_date'],$item['item_id']]);
                jsonResponse(200,['success'=>true,'message'=>'Lost-item report updated successfully.']);
            }
            if($method==='DELETE') {
                $pdo->prepare('DELETE FROM items WHERE item_id=?')->execute([$item['item_id']]);
                jsonResponse(200,['success'=>true,'message'=>'Lost-item report deleted successfully.']);
            }
        }
        if($method==='GET' && $path=='/finder/matches') {
            $stmt=$pdo->prepare('SELECT ma.match_id,ma.match_score,ma.finder_response,ma.admin_status,l.item_name lost_item_name,f.item_name found_item_name,f.location FROM matches ma JOIN items l ON l.item_id=ma.lost_item_id JOIN items f ON f.item_id=ma.found_item_id WHERE l.user_id=? ORDER BY ma.created_at DESC'); $stmt->execute([$user['user_id']]);
            jsonResponse(200,['success'=>true,'matches'=>$stmt->fetchAll()]);
        }
        if(preg_match('#^/finder/matches/(\d+)$#',$path,$m) && $method==='GET') {
            $stmt=$pdo->prepare('SELECT ma.*,l.item_name lost_item_name,l.description lost_description,l.location lost_location,l.item_date lost_date,f.item_name found_item_name,f.category found_category,f.description found_description,f.location found_location,f.item_date found_date,f.image_path FROM matches ma JOIN items l ON l.item_id=ma.lost_item_id JOIN items f ON f.item_id=ma.found_item_id WHERE ma.match_id=? AND l.user_id=?'); $stmt->execute([(int)$m[1],$user['user_id']]); $match=$stmt->fetch();
            if(!$match) jsonResponse(404,['success'=>false,'message'=>'Match not found.']);
            jsonResponse(200,['success'=>true,'data'=>$match]);
        }
        if(preg_match('#^/finder/matches/(\d+)/response$#',$path,$m) && $method==='PATCH') {
            if(!isset($input['response']) || !in_array($input['response'],['CONFIRMED','REJECTED'],true)) jsonResponse(422,['success'=>false,'message'=>'Response must be CONFIRMED or REJECTED.']);
            $stmt=$pdo->prepare('SELECT ma.* FROM matches ma JOIN items l ON l.item_id=ma.lost_item_id WHERE ma.match_id=? AND l.user_id=?'); $stmt->execute([(int)$m[1],$user['user_id']]); $match=$stmt->fetch();
            if(!$match) jsonResponse(404,['success'=>false,'message'=>'Match not found.']);
            $pdo->prepare('UPDATE matches SET finder_response=? WHERE match_id=?')->execute([$input['response'],(int)$m[1]]);
            $pdo->prepare('UPDATE items SET status=? WHERE item_id=?')->execute([$input['response']==='CONFIRMED'?'CONFIRMED':'OPEN',(int)$match['lost_item_id']]);
            logActivity($pdo,(int)$user['user_id'],'MATCH_RESPONSE',"Match {$m[1]} {$input['response']}.");
            notify($pdo,(int)$user['user_id'],'Match confirmation received',$input['response']==='CONFIRMED'?'Your match confirmation has been submitted.':'You rejected the suggested match.');
            jsonResponse(200,['success'=>true,'message'=>'Your match response has been submitted.','data'=>['match_id'=>(int)$m[1],'finder_response'=>$input['response']]]);
        }
    }

    if(str_starts_with($path,'/user')) {
        requireRole($user,['NORMAL_USER']); requireActive($user);
        if($method==='POST' && $path=='/user/found-items') {
            $error=itemFieldsValid($input); if($error) jsonResponse(422,['success'=>false,'message'=>$error]);
            $stmt=$pdo->prepare('INSERT INTO items(user_id,item_name,category,report_type,description,location,item_date,image_path,status) VALUES(?,?,?,?,?,?,?,?,\'OPEN\')');
            $stmt->execute([$user['user_id'],trim($input['item_name']),trim($input['category']),'FOUND',trim($input['description']),trim($input['location']),$input['item_date'],isset($input['image_path'])?(string)$input['image_path']:null]);
            $id=(int)$pdo->lastInsertId();
            $item=$pdo->prepare('SELECT * FROM items WHERE item_id=?'); $item->execute([$id]); $saved=$item->fetch();
            createPossibleMatches($pdo,$saved);
            logActivity($pdo,(int)$user['user_id'],'FOUND_ITEM_REPORTED',"Reported found item $id.");
            jsonResponse(201,['success'=>true,'message'=>'Found item reported successfully.','data'=>['item_id'=>$id,'report_type'=>'FOUND','status'=>'OPEN']]);
        }
        if($method==='GET' && $path=='/user/found-items') jsonResponse(200,['success'=>true,'items'=>$pdo->query('SELECT * FROM items WHERE report_type=\'FOUND\' AND user_id='.$pdo->quote((string)$user['user_id']))->fetchAll()]);
        if(preg_match('#^/user/found-items/(\d+)$#',$path,$m)) {
            $stmt=$pdo->prepare('SELECT * FROM items WHERE item_id=? AND user_id=? AND report_type=\'FOUND\''); $stmt->execute([(int)$m[1],$user['user_id']]); $item=$stmt->fetch();
            if(!$item) jsonResponse(404,['success'=>false,'message'=>'Found-item report not found.']);
            if($method==='GET') jsonResponse(200,['success'=>true,'data'=>$item]);
            if($method==='PUT') {
                $error=itemFieldsValid($input); if($error) jsonResponse(422,['success'=>false,'message'=>$error]);
                $pdo->prepare('UPDATE items SET item_name=?,category=?,description=?,location=?,item_date=? WHERE item_id=?')->execute([trim($input['item_name']),trim($input['category']),trim($input['description']),trim($input['location']),$input['item_date'],$item['item_id']]);
                jsonResponse(200,['success'=>true,'message'=>'Found-item report updated successfully.']);
            }
            if($method==='DELETE') {
                $pdo->prepare('DELETE FROM items WHERE item_id=?')->execute([$item['item_id']]);
                jsonResponse(200,['success'=>true,'message'=>'Found-item report deleted successfully.']);
            }
        }
    }

    if($method==='GET' && $path=='/notifications') {
        $stmt=$pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC'); $stmt->execute([$user['user_id']]);
        jsonResponse(200,['success'=>true,'notifications'=>$stmt->fetchAll()]);
    }
    if(preg_match('#^/notifications/(\d+)/read$#',$path,$m) && $method==='PATCH') {
        $pdo->prepare('UPDATE notifications SET is_read=TRUE WHERE notification_id=? AND user_id=?')->execute([(int)$m[1],$user['user_id']]);
        jsonResponse(200,['success'=>true,'message'=>'Notification marked as read.']);
    }

    jsonResponse(404,['success'=>false,'message'=>'API endpoint not found.']);
} catch (Throwable $e) {
    $debug=env('APP_ENV','local')==='local';
    jsonResponse(500,['success'=>false,'message'=>'An internal server error occurred.','error'=>$debug?$e->getMessage():null]);
}
