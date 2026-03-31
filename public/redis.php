<?php
$redis = new Redis();
$redis->connect('127.0.0.1', 6379);
$redis->set('test_key', 'working');
echo $redis->get('test_key'); // Should output "working"
?>