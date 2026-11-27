<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
define('RODAX_TEST_DATABASE','rodax_test');
session_save_path(sys_get_temp_dir());
