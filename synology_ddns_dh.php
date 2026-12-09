<?php

// Responses
//
// good - Update successfully.
// nochg - Update successfully but the IP address have not changed.
// nohost - The hostname specified does not exist in this user account.
// abuse - The hostname specified is blocked for update abuse.
// notfqdn - The hostname specified is not a fully-qualified domain name.
// badauth - Authenticate failed.
// 911 - There is a problem or scheduled maintenance on provider side
// badagent - The user agent sent bad request(like HTTP method/parameters is not permitted)
// badresolv - Failed to connect to because failed to resolve provider address.
// badconn - Failed to connect to provider because connection timeout.


// DreamHost DNS API
// https://developers.dreamhost.com/#tag/dns-overview


// set DH_API_KEY to your key (per https://panel.dreamhost.com/?tree=api.dashboard)
// probably should limit this key to dns modifications only
$DH_API_KEY = "";

// set HOSTS to contain an array of fields that can be modified
// only entries in this list will be updated
$HOSTS = array("myhost.example.com");

// set a password.  If you wish to restrict this, set a password here
// and then pass make your url request to include 'passwd' key
// set to "" if you do not wish to have a password
$PASSWD = "";

// Used to prefix the UUID for the DreamHost API
// (and in the comment if you choose)
$APP_NAME = "synology-ddns-dh";

// Base URL for the DreamHost API. You probably don't need to change this.
$BASE_URL = "https://api.dreamhost.com/v1/dns/";



// ==========================
// The fun stuff starts here.
// ==========================
$OPTS = array();

if (PHP_SAPI === "cli") {

	$shortopts  = "h::"; // host
	$shortopts .= "a::"; // IP address
	$shortopts .= "p::"; // password

	$longopts  = array(
		"host::",
		"address::",
		"password::"
	);

	$cl_OPTS = getopt($shortopts, $longopts);

	if (isset($cl_OPTS["h"]) || isset($cl_OPTS["host"])) {
		$OPTS["host"] = isset($cl_OPTS["h"]) ? $cl_OPTS["h"] : $cl_OPTS["host"];
	}

	if (isset($cl_OPTS["a"]) || isset($cl_OPTS["address"])) {
		$OPTS["address"] = isset($cl_OPTS["a"]) ? $cl_OPTS["a"] : $cl_OPTS["address"];
	}

	if (isset($cl_OPTS["p"]) || isset($cl_OPTS["password"])) {
		$OPTS["password"] = isset($cl_OPTS["p"]) ? $cl_OPTS["p"] : $cl_OPTS["password"];
	}

} else if (isset($_REQUEST)) { // HTTP request

	$OPTS["host"] = $_REQUEST["host"];
	$OPTS["address"] = $_REQUEST["myip"];
	$OPTS["password"] = $_REQUEST["passwd"];

} else {
	die("Must run from command line or HTTP request");
}


// Basic error checking

if (!isset($OPTS["host"])) {
	fail("nohost".PHP_EOL);
}

if (!isset($OPTS["address"])) {
	fail("noip.".PHP_EOL);
}

if (!isset($OPTS["password"]) || $PASSWD != $OPTS["password"]) { 
	fail("badauth - incorrect or missing password".PHP_EOL);
}


// Get the actual host from the host string, which also contained the domain
$pieces = explode('.', $OPTS["host"]);
$OPTS["host"] = array_shift($pieces);
$OPTS["domain"] = implode('.', $pieces);

// Build the endpoint from base URL and the domain we just found
$req_url = $BASE_URL.$OPTS["domain"];

// Get the current IP from DNS
$current_ip = get_ip($req_url, $OPTS["host"]);

// Update the IP if it's not the same
if ($current_ip != $OPTS['address']) {
	update_ip($req_url, $OPTS['host'], $current_ip, $OPTS['address']);
}

//
// Functions
//

function get_ip($url, $host){
	$url = $url."?name=".$host."&type=A,AAAA";

	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Authorization: Bearer '.$GLOBALS["DH_API_KEY"]]);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	$res = curl_exec($ch);

	if (empty($res)) {
		return(false);
	} else {
		$json = json_decode($res);
		$data = $json->data;
		return($json->data[0]->value);
	}
}


function update_ip($req_url, $host, $current_ip, $new_ip){

	$ch = curl_init($req_url);

	curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json', 'Content-Type: application/json', 'Authorization: Bearer '.$GLOBALS["DH_API_KEY"]]);
	curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
		'currentRecord' => [
			'name' => $host,
			'type' => 'A',
			'value' => $current_ip
		],
		'newRecord' => [
			'name' => $host,
			'type' => 'A',
			'fields' => [
				'ip' => $new_ip
			]
		]
	]));

	$resp = curl_exec($ch);
}


function fail($str) {
	printf("error: %s",$str);
	exit(false);
}




