#!/usr/bin/php
<?php
/**
 * FortiGate Firewall Policy Low-Level Discovery Script for Zabbix
 *
 * This script uses FortiGate REST API to discover and monitor firewall policies
 *
 * Arguments:
 * $argv[1] - FortiGate IP/hostname
 * $argv[2] - API token
 * $argv[3] - VDOM (default: root)
 * $argv[4] - Operation mode (0-2)
 * $argv[5] - Policy ID (for modes 1-2)
 *
 * Operation modes:
 * 0 - LLD discovery (returns JSON with firewall policies)
 * 1 - Get bytes for specific policy
 * 2 - Get packets for specific policy
 */

function fortigate_api_call($host, $token, $endpoint, $vdom = 'root') {
    $url = "https://{$host}/api/v2/{$endpoint}";
    if ($vdom && $vdom != 'global') {
        $url .= "?vdom={$vdom}";
    }

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        "Authorization: Bearer {$token}"
    ));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code != 200) {
        error_log("FortiGate API error: HTTP {$http_code}");
        return null;
    }

    $data = json_decode($response, true);
    return $data;
}

// Parse arguments
$host = $argv[1];
$token = $argv[2];
$vdom = isset($argv[3]) ? $argv[3] : 'root';
$mode = isset($argv[4]) ? $argv[4] : 0;
$policy_id = isset($argv[5]) ? $argv[5] : null;

// Get firewall policies from FortiGate
$result = fortigate_api_call($host, $token, "monitor/firewall/policy", $vdom);

if (!$result || !isset($result['results'])) {
    error_log("Failed to get firewall policies from FortiGate");
    exit(1);
}

// Build policy list indexed by policy ID
// Only include policies with names (comments) for monitoring
$idList = array();
foreach ($result['results'] as $policy) {
    $policyid = $policy['policyid'];

    // Get policy configuration to retrieve name/comment
    $config = fortigate_api_call($host, $token, "cmdb/firewall/policy/{$policyid}", $vdom);

    $name = '';
    if (isset($config['results'][0]['name']) && strlen($config['results'][0]['name']) > 0) {
        $name = $config['results'][0]['name'];
    } elseif (isset($config['results'][0]['comments']) && strlen($config['results'][0]['comments']) > 0) {
        $name = $config['results'][0]['comments'];
    }

    // Skip policies without names/comments
    if (strlen($name) < 1) {
        continue;
    }

    $idList[$policyid] = array(
        "id" => $policyid,
        "name" => $name,
        "bytes" => isset($policy['bytes']) ? $policy['bytes'] : 0,
        "packets" => isset($policy['packets']) ? $policy['packets'] : 0,
        "hit_count" => isset($policy['hit_count']) ? $policy['hit_count'] : 0,
        "active_sessions" => isset($policy['active_sessions']) ? $policy['active_sessions'] : 0,
        "last_used" => isset($policy['last_used']) ? $policy['last_used'] : 0
    );
}

// Execute operation based on mode
switch ($mode) {
    case 0:
        // LLD Discovery - return JSON for Zabbix
        $d = 0;
        print('{ "data":[');
        foreach ($idList as $i) {
            if ($d == 0) {
                $pre = '';
            } else {
                $pre = ',';
            }

            if (strlen($i['id']) > 0) {
                print $pre . '{ "{#FIREWALLID}":"' . $i['id'] . '",' .
                    '"{#FIREWALLNAME}":"' . addslashes($i['name']) . '"' .
                    '}';
            }
            $d++;
        }
        print(']}');
        break;

    case 1:
        // Get bytes for specific policy
        if (isset($idList[$policy_id]) && strlen($idList[$policy_id]['bytes']) > 0) {
            print $idList[$policy_id]['bytes'];
        } else {
            print 0;
        }
        break;

    case 2:
        // Get packets for specific policy
        if (isset($idList[$policy_id]) && strlen($idList[$policy_id]['packets']) > 0) {
            print $idList[$policy_id]['packets'];
        } else {
            print 0;
        }
        break;

    default:
        error_log("Invalid operation mode: {$mode}");
        exit(1);
}
?>
