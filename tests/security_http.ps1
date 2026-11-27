$ErrorActionPreference='Stop'
$env:RODAX_TEST_MODE='1'
$root=Split-Path $PSScriptRoot
$port=18973
$base="http://127.0.0.1:$port"
if(Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue){throw 'Porta de testes ocupada.'}
$server=Start-Process C:\xampp\php\php.exe -ArgumentList @('-S',"127.0.0.1:$port",'-t','public','public/index.php') -WorkingDirectory $root -WindowStyle Hidden -PassThru
try{
 Start-Sleep -Milliseconds 500
 if($server.HasExited){throw 'Servidor isolado indisponível.'}
 $page=Invoke-WebRequest "$base/entrar" -SessionVariable client
 foreach($header in @('X-Content-Type-Options','X-Frame-Options','Permissions-Policy','Referrer-Policy','Content-Security-Policy-Report-Only')){if(!$page.Headers[$header]){throw "Cabeçalho ausente: $header"}}
 foreach($path in @('/.env','/backups/','/database/migrations/001_initial.sql','/storage/php-errors.log','/php-server.err.log','/uploads/example.php','/sair')){$r=Invoke-WebRequest "$base$path" -SkipHttpErrorCheck;if($r.StatusCode -ne 404){throw "$path deveria retornar 404"}}
 $bad=Invoke-WebRequest "$base/sair" -Method Post -SkipHttpErrorCheck -WebSession $client
 if($bad.StatusCode -ne 419){throw 'Logout sem CSRF aceito'}
 $token=[regex]::Match($page.Content,'name="_token" value="([^"]+)"').Groups[1].Value
 if(!$token){throw 'Token ausente'}
 $good=Invoke-WebRequest "$base/sair" -Method Post -Body @{_token=$token} -WebSession $client
 if($good.StatusCode -ne 200 -or $good.BaseResponse.RequestMessage.RequestUri.AbsolutePath -ne '/'){throw 'Logout válido não redirecionou'}
 Write-Output 'OK cabeçalhos, recursos privados, uploads e logout GET/POST'
} finally {if(!$server.HasExited){$server.Kill();$server.WaitForExit()}}
