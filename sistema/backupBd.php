<?php
include('clases/conexion.php');
//Datos de la base de datos
$mysqlDatabaseName ='decimo';
$mysqlUserName ='db_user';
$mysqlPassword ='db_pass';
$mysqlHostName ='localhost';
$mysqlExportPath ='db_daily_backup.sql';
$output=null;
$retval=null;
// Backup con mysqldump
$command='mysqldump ' .$host .' -u' .$us .' -p' .$pw .' ' .$dbname .' > ' .$mysqlExportPath;
echo $command;
exec($command, $output, $retval);
print_r($output);
echo "<br>";
print_r($retval);

?>