# CLAUDE.md - AI Assistant Guide for zabbix-fortigate

## Project Overview

This is a Zabbix monitoring integration project for Fortinet FortiGate firewalls. It provides external scripts and templates to enable comprehensive monitoring of FortiGate devices through Zabbix, including wireless clients and firewall policy statistics.

**Project Type:** Zabbix Integration / Monitoring Scripts
**Primary Language:** PHP
**Target Platform:** Zabbix monitoring system with FortiGate firewalls
**License:** BSD-style (see LICENSE.md)

## Repository Structure

```
.
├── externalscripts/              # Zabbix external scripts directory
│   ├── wireless_clients_lld.php  # Low-Level Discovery for wireless clients
│   └── firewall_lld.php          # Low-Level Discovery for firewall policies
├── templates/                    # Zabbix template files
│   ├── fortigate.xml            # FortiGate monitoring template (new)
│   └── mikrotik.xml             # Legacy MikroTik template
├── LICENSE.md                   # BSD-style license
├── README.md                    # Project documentation
├── CLAUDE.md                    # This file
└── .gitignore                   # Git ignore rules
```

## Key Components

### 1. External Scripts (PHP)

Both scripts use the FortiGate REST API for monitoring and follow a similar pattern for Zabbix Low-Level Discovery (LLD):

#### wireless_clients_lld.php
**Purpose:** Discovers and monitors wireless clients on FortiGate/FortiAP devices

**API Endpoint Used:** `/api/v2/monitor/wifi/client`

**Command-line Arguments:**
- `$argv[1]`: FortiGate device IP/hostname
- `$argv[2]`: API token (NOT username/password)
- `$argv[3]`: VDOM (default: root)
- `$argv[4]`: Operation mode (0-8)
- `$argv[5]`: MAC address (for modes 1-8)

**Operation Modes:**
- `0`: LLD discovery (returns JSON with wireless clients)
- `1`: Get bytes received for specific MAC
- `2`: Get bytes transmitted for specific MAC
- `3`: Get TX rate (Mbps)
- `4`: Get RX rate (Mbps)
- `5`: Get signal-to-noise ratio
- `6`: Get signal strength (RSSI)
- `7`: Get channel
- `8`: Get connection time

**Key Features:**
- Uses cURL for HTTPS REST API calls
- Token-based authentication (Bearer token)
- Queries `/api/v2/monitor/wifi/client` endpoint
- Extracts comprehensive wireless client metrics from JSON response
- Handles missing client names by using MAC address as fallback
- Converts rates from kbps to Mbps
- Returns 0 for missing/empty values instead of suppressing errors
- Supports VDOM-aware monitoring

**Response Fields Mapped:**
- `mac` → MAC address (identifier)
- `host` → Client hostname/name
- `tx_bytes`, `rx_bytes` → Traffic counters
- `tx_rate`, `rx_rate` → Connection speeds (kbps)
- `snr` → Signal-to-noise ratio
- `rssi` → Signal strength
- `channel` → WiFi channel
- `online_time` → Connection duration
- `ssid`, `vap` → Access point info

#### firewall_lld.php
**Purpose:** Discovers and monitors firewall policies with statistics

**API Endpoints Used:**
- `/api/v2/monitor/firewall/policy` (statistics)
- `/api/v2/cmdb/firewall/policy/{id}` (configuration/names)

**Command-line Arguments:**
- `$argv[1]`: FortiGate device IP/hostname
- `$argv[2]`: API token
- `$argv[3]`: VDOM (default: root)
- `$argv[4]`: Operation mode (0-2)
- `$argv[5]`: Policy ID (for modes 1-2)

**Operation Modes:**
- `0`: LLD discovery (returns JSON with firewall policies)
- `1`: Get bytes for specific policy
- `2`: Get packets for specific policy

**Key Features:**
- Queries both monitor and config APIs to get complete policy info
- Filters to only include policies with names/comments for monitoring
- Tracks bytes and packets per firewall policy
- Uses `addslashes()` to escape policy names in JSON output
- Returns 0 for missing values consistently
- Supports VDOM-aware monitoring

**Response Fields Mapped:**
- `policyid` → Policy ID (identifier)
- `name` or `comments` → Policy description
- `bytes` → Total bytes processed
- `packets` → Total packets processed
- `hit_count` → Number of hits
- `active_sessions` → Current sessions
- `last_used` → Last activity timestamp

### 2. Zabbix Templates

#### fortigate.xml (NEW)
**Format:** Zabbix 2.0 XML export format
**Template Name:** FortiGate
**Applications Defined:**
- Firewall
- Wireless
- Resources

**Key Features:**
- SNMP-based system monitoring (CPU, Memory)
- Uses FortiGate-specific OIDs:
  - `.1.3.6.1.4.1.12356.101.4.1.4.0` - Total Memory
  - `.1.3.6.1.4.1.12356.101.4.1.3.0` - CPU Usage
- Integration with external scripts for WiFi/Firewall LLD
- Uses macros: `{$FORTIGATE_API_TOKEN}`, `{$FORTIGATE_VDOM}`, `{$SNMP_COMMUNITY}`
- Discovery rules for wireless clients and firewall policies
- Item prototypes for automatic metric collection
- 60-300 second polling intervals
- 90-day history, 365-day trends

#### mikrotik.xml (LEGACY)
Original MikroTik template preserved for reference and backwards compatibility.

## Dependencies

### Required
- **PHP CLI** with cURL extension enabled
- **cURL library** for HTTPS API communication
- **Zabbix server/proxy** with external scripts support
- **FortiGate API access** (HTTPS port 443)
- **Valid API token** generated on FortiGate

### Optional
- **SNMP access** to FortiGate for system metrics

### No Longer Required
- ~~PEAR2_Net_RouterOS~~ (was for MikroTik, not needed for FortiGate)

## Code Conventions

### PHP Scripts
- **Authentication:** Bearer token (not username/password)
- **API Method:** cURL-based HTTPS REST calls
- **Shebang:** Scripts start with `#!/usr/bin/php`
- **Error Handling:** Uses `error_log()` for errors, returns 0 for missing values
- **SSL Verification:** Disabled (CURLOPT_SSL_VERIFYPEER = false) for ease of use
- **Output Format:**
  - Mode 0: JSON for Zabbix LLD format `{"data":[...]}`
  - Other modes: Plain text numeric values
- **Naming:**
  - Variables use snake_case: `$mac_addr`, `$policy_id`
  - API fields use snake_case: `tx_bytes`, `rx_bytes`
  - Functions use snake_case: `fortigate_api_call()`

### Common Function Pattern
Both scripts share a common `fortigate_api_call()` function:
```php
function fortigate_api_call($host, $token, $endpoint, $vdom = 'root') {
    // Builds URL with VDOM parameter
    // Sets up cURL with Bearer authentication
    // Returns decoded JSON array or null on error
}
```

### Macro Format
- Zabbix LLD macros use uppercase with hash: `{#WIRELESSID}`, `{#FIREWALLID}`
- Template macros use dollar sign: `{$FORTIGATE_API_TOKEN}`, `{$FORTIGATE_VDOM}`

## Development Workflow

### Branch Strategy
- Main branch: Contains original MikroTik version
- Feature branches: Follow pattern `claude/{description}-{session-id}`
- Current FortiGate branch: `claude/fortinet-integration-mhz3a4lkmrkg1zcu-017HpxFmtfnt1NLKUdg4axPD`

### Git Workflow
1. Always develop on designated feature branch
2. Use descriptive commit messages
3. Push with `git push -u origin <branch-name>`
4. Branch names must start with `claude/` for CI/CD compatibility

## Testing Guidelines

### Manual Testing PHP Scripts

**Test wireless_clients_lld.php:**
```bash
# Discovery mode
./externalscripts/wireless_clients_lld.php 192.168.1.99 your_api_token root 0

# Get signal strength for a specific MAC
./externalscripts/wireless_clients_lld.php 192.168.1.99 your_api_token root 6 aa:bb:cc:dd:ee:ff
```

**Test firewall_lld.php:**
```bash
# Discovery mode
./externalscripts/firewall_lld.php 192.168.1.99 your_api_token root 0

# Get bytes for a specific policy ID
./externalscripts/firewall_lld.php 192.168.1.99 your_api_token root 1 5
```

### Testing Considerations
- Requires actual FortiGate device or test environment
- Verify JSON output is valid for LLD mode (use `jq` or online validator)
- Check error handling with invalid API tokens
- Test with devices that have no wireless clients/firewall policies
- Validate SNMP community string in template
- Test VDOM support with multi-VDOM environments

## Security Considerations

### Improvements Over MikroTik Version
- **Token-based auth:** API token instead of username/password in CLI
- **Better error handling:** Uses `error_log()` instead of suppressing with `@`
- **Consistent returns:** Always returns numeric values (0 for missing)

### Remaining Security Concerns
- **Token in CLI:** API token passed as command-line argument (visible in process list)
- **SSL Verification Disabled:** cURL doesn't verify SSL certificates
- **No Input Validation:** Direct use of `$argv` without sanitization
- **Token Storage:** API token stored as Zabbix macro (plaintext in database)

### Recommendations
1. Use Zabbix vault integration for API token management (Zabbix 5.2+)
2. Consider enabling SSL verification if using trusted certificates
3. Implement IP-based access restrictions on FortiGate API admin
4. Use dedicated read-only API admin profile on FortiGate
5. Monitor API access logs on FortiGate

## Known Issues and Solutions

### Fixed Issues from MikroTik Version
1. ✅ **JSON Syntax Error:** Fixed missing comma in firewall LLD JSON output
2. ✅ **Heavy Error Suppression:** Replaced `@` operator with proper error handling
3. ✅ **Inconsistent Empty Values:** Now consistently returns 0 for missing values
4. ✅ **Fragile String Parsing:** Uses JSON API responses instead of parsing text
5. ✅ **Dependency Management:** Removed external library dependency (PEAR2)

### Potential Issues
1. **API Rate Limiting:** FortiGate may throttle excessive API calls
2. **VDOM Permissions:** API token must have access to specified VDOM
3. **Large Policy Sets:** Discovery may be slow with hundreds of firewall policies (makes 2 API calls per policy)
4. **Transient Clients:** Short-lived WiFi clients may appear/disappear between discovery runs

## Adding New Features

### Adding a New Monitoring Mode

For wireless_clients_lld.php (example: adding SNR monitoring):

1. Add new case to switch statement:
```php
case 9:
    // Get some new metric
    if (isset($idList[$mac]) && strlen($idList[$mac]['new-metric']) > 0) {
        print $idList[$mac]["new-metric"];
    } else {
        print 0;
    }
    break;
```

2. Update the header comment with new mode documentation
3. Update CLAUDE.md with the new mode
4. Test thoroughly

### Adding New API Endpoints

1. Research FortiGate API documentation for endpoint
2. Test endpoint manually with curl:
```bash
curl -k -H "Authorization: Bearer TOKEN" \
  "https://FORTIGATE_IP/api/v2/monitor/ENDPOINT?vdom=root"
```
3. Add new PHP script following existing pattern
4. Update Zabbix template with discovery rule
5. Document in README.md and CLAUDE.md

### Modifying the Zabbix Template

1. Import current template into Zabbix
2. Make changes via UI
3. Export updated template (XML format)
4. Replace or update fortigate.xml
5. Test import on clean Zabbix instance
6. Document changes in git commit

## API Reference

### FortiGate REST API Structure

**Base URL Format:**
```
https://{host}/api/v2/{category}/{endpoint}?vdom={vdom}
```

**Categories:**
- `monitor` - Real-time statistics and dynamic data
- `cmdb` - Configuration database (settings)
- `log` - Log data retrieval

**Authentication Header:**
```
Authorization: Bearer {api_token}
```

**Common Response Format:**
```json
{
  "http_method": "GET",
  "results": [...],
  "vdom": "root",
  "path": "...",
  "name": "...",
  "status": "success",
  "serial": "...",
  "version": "...",
  "build": ...
}
```

### Key Endpoints Used

| Endpoint | Purpose | Returns |
|----------|---------|---------|
| `/api/v2/monitor/wifi/client` | Get wireless clients | Array of client objects with stats |
| `/api/v2/monitor/firewall/policy` | Get firewall stats | Array of policy statistics |
| `/api/v2/cmdb/firewall/policy/{id}` | Get policy config | Policy configuration including name |

## Deployment Notes

### Installation Steps
1. Generate API token on FortiGate (System > Administrators > REST API Admin)
2. Copy scripts to Zabbix external scripts directory (usually `/usr/lib/zabbix/externalscripts/`)
3. Make scripts executable (`chmod +x`)
4. Ensure ownership is correct (`chown zabbix:zabbix`)
5. Verify PHP has cURL extension (`php -m | grep curl`)
6. Import template into Zabbix
7. Configure macros on host or template level
8. Assign template to FortiGate hosts
9. Wait for discovery to run (or trigger manually)

### File Permissions
- Scripts must be executable by zabbix user
- Recommended: 755 permissions
- Owner: zabbix:zabbix

### FortiGate Configuration
- Enable HTTPS access on management interface
- Create REST API Admin with read permissions
- Configure trusted hosts for API admin (Zabbix server IP)
- Optionally enable SNMP for system metrics

## AI Assistant Guidelines

### When Modifying PHP Scripts
- Preserve the operation mode switch structure for backwards compatibility
- Maintain consistent error handling (error_log + return 0)
- Keep the shared `fortigate_api_call()` function DRY
- Test JSON output format for LLD compliance
- Update operation mode documentation in file header
- Consider API call efficiency (minimize calls per operation)

### When Modifying Templates
- Keep XML well-formed and Zabbix 2.0 compatible
- Don't break existing item keys (impacts existing hosts)
- Document any new macros required
- Use appropriate polling intervals (don't overload FortiGate API)
- Consider upgrade path for existing deployments
- Test discovery rules with edge cases (0 items, many items)

### When Adding Features
- Follow existing code patterns for consistency
- Consult FortiGate API documentation at Fortinet Developer Network (FNDN)
- Consider multi-VDOM environments
- Think about API rate limits and performance
- Add error handling for API failures
- Document new features in README.md and CLAUDE.md

### Code Quality Standards
- Use proper error handling instead of error suppression
- Validate API responses before processing
- Return consistent data types (0 instead of empty string)
- Add PHPDoc comments for functions
- Use meaningful variable names
- Consider adding input validation for security

## Migration from MikroTik

This project was originally designed for MikroTik RouterOS and has been adapted for FortiGate:

### Key Changes
- **API:** RouterOS API → FortiGate REST API
- **Auth:** Username/Password → API Token
- **Protocol:** Proprietary binary protocol → HTTPS/JSON
- **Library:** PEAR2_Net_RouterOS → cURL
- **Arguments:** $argv[2] and $argv[3] changed from user/pass to token/vdom

### Backwards Compatibility
The original MikroTik template is preserved as `templates/mikrotik.xml` for reference.

## Useful Resources

- [Fortinet Developer Network (FNDN)](https://fndn.fortinet.net/) - Official API documentation
- [FortiOS REST API Reference](https://docs.fortinet.com/document/fortigate/7.4.0/rest-api) - Comprehensive API guide
- [Zabbix Low-Level Discovery Documentation](https://www.zabbix.com/documentation/current/manual/discovery/low_level_discovery)
- [Zabbix External Scripts](https://www.zabbix.com/documentation/current/manual/config/items/itemtypes/external)
- [FortiGate SNMP OID Reference](https://docs.fortinet.com/document/fortigate/7.4.0/snmp-mib-reference)

## Contact and Contribution

**Original Authors (MikroTik version):**
- Welby McRoberts <zabbix@whmcr.com>
- Alexei Andreyev
- Contributors: https://github.com/welbymcroberts/zabbix-mikrotik/contributors

**FortiGate Port:** Adapted for FortiGate REST API in 2025

**License:** BSD-style (see LICENSE.md)

---

*This CLAUDE.md file documents the FortiGate version of the monitoring scripts. Last updated: 2025-11-14*
