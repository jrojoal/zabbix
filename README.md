zabbix-fortigate
================

A Repo full of scripts and templates for FortiGate monitoring with Zabbix

## Overview

This project provides comprehensive monitoring for Fortinet FortiGate firewalls using Zabbix, including:

- **Wireless Client Monitoring** - Low-Level Discovery and monitoring of WiFi clients connected to FortiGate/FortiAP
- **Firewall Policy Statistics** - Automatic discovery and monitoring of firewall policy bytes/packets
- **SNMP Monitoring** - CPU, Memory, and other system resources

## Requirements

- Zabbix Server 2.0 or later
- FortiGate firewall with FortiOS 6.2+
- PHP with cURL support on Zabbix server/proxy
- FortiGate API access token
- SNMP access to FortiGate (optional, for system metrics)

## Installation

### 1. Generate FortiGate API Token

On your FortiGate:
1. Navigate to **System > Administrators**
2. Click **Create New > REST API Admin**
3. Set a username and configure trusted hosts
4. Copy the generated API token (you won't see it again!)

### 2. Install Scripts

Copy the scripts to your Zabbix external scripts directory:

```bash
cp externalscripts/*.php /usr/lib/zabbix/externalscripts/
chmod +x /usr/lib/zabbix/externalscripts/*.php
chown zabbix:zabbix /usr/lib/zabbix/externalscripts/*.php
```

### 3. Import Template

1. In Zabbix web interface, go to **Configuration > Templates**
2. Click **Import**
3. Select `templates/fortigate.xml`
4. Import the template

### 4. Configure Macros

On your FortiGate host in Zabbix, configure the following macros:

- `{$FORTIGATE_API_TOKEN}` - Your FortiGate API token
- `{$FORTIGATE_VDOM}` - VDOM name (default: root)
- `{$SNMP_COMMUNITY}` - SNMP community string (default: public)

### 5. Assign Template

Assign the **FortiGate** template to your FortiGate hosts.

## Features

### Wireless Client Monitoring

Automatically discovers and monitors:
- Client MAC addresses and names
- RX/TX bytes and rates
- Signal strength (RSSI)
- Signal-to-noise ratio
- Channel information
- Connection time
- SSID association

### Firewall Policy Monitoring

Automatically discovers and monitors:
- Bytes per second per policy
- Packets per second per policy
- Hit counts
- Active sessions
- Last used timestamp

### System Monitoring (via SNMP)

- CPU usage percentage
- Total memory
- And more (extendable)

## Testing

Test the scripts manually:

```bash
# Test wireless client discovery
./wireless_clients_lld.php <fortigate_ip> <api_token> root 0

# Test firewall policy discovery
./firewall_lld.php <fortigate_ip> <api_token> root 0

# Get specific metrics
./wireless_clients_lld.php <fortigate_ip> <api_token> root 6 aa:bb:cc:dd:ee:ff
```

## Troubleshooting

- Ensure FortiGate HTTPS management is accessible from Zabbix server
- Verify API token has sufficient permissions
- Check Zabbix server logs: `/var/log/zabbix/zabbix_server.log`
- Test scripts manually to verify API connectivity
- Ensure PHP cURL extension is installed: `php -m | grep curl`

## Legacy MikroTik Version

The original MikroTik version of this project is available in the main branch. This FortiGate fork provides similar functionality using FortiGate's REST API instead of RouterOS API.

## License

See LICENSE.md for license information.

## Contributing

Contributions are welcome! Please feel free to submit pull requests or open issues.
