<?php
// Customer web replies are disabled.
http_response_code(403);
echo 'Replying to messages via the web is disabled.';
exit;
