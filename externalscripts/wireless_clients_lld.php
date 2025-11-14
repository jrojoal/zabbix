#!/usr/bin/php
<?php
/**
 * FortiGate Wireless Clients Low-Level Discovery Script for Zabbix
 *
 * This script uses FortiGate REST API to discover and monitor wireless clients
 *
 * Arguments:
 * $argv[1] - FortiGate IP/hostname
 * $argv[2] - API token
 * $argv[3] - VDOM (default: root)
 * $argv[4] - Operation mode (0-8)
 * $argv[5] - MAC address (for modes 1-8)
 *
 * Operation modes:
 * 0 - LLD discovery (returns JSON with wireless clients)
 * 1 - Get bytes received for specific MAC
 * 2 - Get bytes transmitted for specific MAC
 * 3 - Get TX rate (Mbps)
 * 4 - Get RX rate (Mbps)
 * 5 - Get signal-to-noise ratio
 * 6 - Get signal strength (RSSI)
 * 7 - Get channel
 * 8 - Get connection time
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
$mac = isset($argv[5]) ? strtolower($argv[5]) : null;

// Get wireless clients from FortiGate
$result = fortigate_api_call($host, $token, "monitor/wifi/client", $vdom);

if (!$result || !isset($result['results'])) {
    error_log("Failed to get wireless clients from FortiGate");
    exit(1);
}

// Build client list indexed by MAC address
$idList = array();
foreach ($result['results'] as $client) {
    $mac_addr = strtolower($client['mac']);
    $name = isset($client['host']) && strlen($client['host']) > 0 ? $client['host'] : $mac_addr;

    $idList[$mac_addr] = array(
        "id" => $mac_addr,
        "name" => $name,
        "mac" => $mac_addr,
        "bytestx" => isset($client['tx_bytes']) ? $client['tx_bytes'] : 0,
        "bytesrx" => isset($client['rx_bytes']) ? $client['rx_bytes'] : 0,
        "tx-rate" => isset($client['tx_rate']) ? $client['tx_rate'] : 0,
        "rx-rate" => isset($client['rx_rate']) ? $client['rx_rate'] : 0,
        "signal-to-noise" => isset($client['snr']) ? $client['snr'] : 0,
        "signal-strength" => isset($client['rssi']) ? $client['rssi'] : 0,
        "channel" => isset($client['channel']) ? $client['channel'] : 0,
        "connection-time" => isset($client['online_time']) ? $client['online_time'] : 0,
        "ssid" => isset($client['ssid']) ? $client['ssid'] : '',
        "vap" => isset($client['vap']) ? $client['vap'] : ''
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

            if (strlen($i['mac']) > 0) {
                print $pre . '{ "{#WIRELESSID}":"' . $i['id'] . '",' .
                    '"{#WIRELESSNAME}":"' . $i['name'] . '",' .
                    '"{#WIRELESSMAC}":"' . $i['mac'] . '",' .
                    '"{#WIRELESSSSID}":"' . $i['ssid'] . '"' .
                    '}';
            }
            $d++;
        }
        print(']}');
        break;

    case 1:
        // Get bytes received for specific MAC
        if (isset($idList[$mac]) && strlen($idList[$mac]['bytesrx']) > 0) {
            print $idList[$mac]['bytesrx'];
        } else {
            print 0;
        }
        break;

    case 2:
        // Get bytes transmitted for specific MAC
        if (isset($idList[$mac]) && strlen($idList[$mac]['bytestx']) > 0) {
            print $idList[$mac]['bytestx'];
        } else {
            print 0;
        }
        break;

    case 3:
        // Get TX rate (convert to Mbps)
        if (isset($idList[$mac]) && strlen($idList[$mac]['tx-rate']) > 0) {
            $rate_kbps = $idList[$mac]['tx-rate'];
            print round($rate_kbps / 1000, 2); // Convert to Mbps
        } else {
            print 0;
        }
        break;

    case 4:
        // Get RX rate (convert to Mbps)
        if (isset($idList[$mac]) && strlen($idList[$mac]['rx-rate']) > 0) {
            $rate_kbps = $idList[$mac]['rx-rate'];
            print round($rate_kbps / 1000, 2); // Convert to Mbps
        } else {
            print 0;
        }
        break;

    case 5:
        // Get signal-to-noise ratio
        if (isset($idList[$mac]) && strlen($idList[$mac]['signal-to-noise']) > 0) {
            print $idList[$mac]["signal-to-noise"];
        } else {
            print 0;
        }
        break;

    case 6:
        // Get signal strength (RSSI)
        if (isset($idList[$mac]) && strlen($idList[$mac]['signal-strength']) > 0) {
            print $idList[$mac]["signal-strength"];
        } else {
            print 0;
        }
        break;

    case 7:
        // Get channel
        if (isset($idList[$mac]) && strlen($idList[$mac]['channel']) > 0) {
            print $idList[$mac]["channel"];
        } else {
            print 0;
        }
        break;

    case 8:
        // Get connection time
        if (isset($idList[$mac]) && strlen($idList[$mac]['connection-time']) > 0) {
            print $idList[$mac]["connection-time"];
        } else {
            print 0;
        }
        break;

    default:
        error_log("Invalid operation mode: {$mode}");
        exit(1);
}
?>
