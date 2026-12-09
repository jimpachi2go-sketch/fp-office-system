<?php
declare(strict_types=1);require __DIR__.'/includes/bootstrap.php';require_admin();
$from=trim((string)($_GET['from']??date('Y-m-01')));$to=trim((string)($_GET['to']??date('Y-m-d')));
$valid=static fn(string $v):bool=>(bool)preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)&&DateTime::createFromFormat('!Y-m-d',$v)!==false;
if(!$valid($from))$from=date('Y-m-01');if(!$valid($to))$to=date('Y-m-d');if($from>$to)[$from,$to]=[$to,$from];$end=(new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d');
header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="fp-office-operations-'.date('Ymd-His').'.csv"');
$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,['担当者','担当件数','完了件数','完了率','期限超過']);
$safeCell=static function(string $value):string{return preg_match('/^[\s]*[=+@-]/u',$value)?"'".$value:$value;};
$q=db()->prepare("SELECT CASE WHEN TRIM(assigned_to)='' THEN '未割当' ELSE assigned_to END staff,COUNT(*) total,SUM(CASE WHEN status='完了' THEN 1 ELSE 0 END) completed,SUM(CASE WHEN due_date IS NOT NULL AND due_date<date('now','localtime') AND status NOT IN ('完了','予約取消') THEN 1 ELSE 0 END) overdue FROM consultations WHERE created_at>=? AND created_at<? GROUP BY CASE WHEN TRIM(assigned_to)='' THEN '未割当' ELSE assigned_to END ORDER BY total DESC,staff");$q->execute([$from.' 00:00:00',$end.' 00:00:00']);foreach($q as $r){$rate=(int)$r['total']?round((int)$r['completed']*100/(int)$r['total'],1).'%':'—';fputcsv($out,[$safeCell((string)$r['staff']),$r['total'],$r['completed'],$rate,$r['overdue']]);}fclose($out);
