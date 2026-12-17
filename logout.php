<?php
require 'helpers.php';
session_destroy();
redirect('login.php');
