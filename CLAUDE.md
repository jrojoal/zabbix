# CLAUDE.md - AI Assistant Guide for zabbix-mikrotik

## Project Overview

This is a Zabbix monitoring integration project for MikroTik routers. It provides external scripts and templates to enable comprehensive monitoring of MikroTik devices through Zabbix, including wireless clients and firewall rules.

**Project Type:** Zabbix Integration / Monitoring Scripts
**Primary Language:** PHP
**Target Platform:** Zabbix monitoring system with MikroTik devices
**License:** BSD-style (see LICENSE.md)

## Repository Structure

```
.
├── externalscripts/           # Zabbix external scripts directory
│   ├── wireless_clients_lld.php  # Low-Level Discovery for wireless clients
│   └── firewall_lld.php          # Low-Level Discovery for firewall rules
├── templates/                 # Zabbix template files
│   └── mikrotik.xml          # Main MikroTik monitoring template (810 lines)
├── LICENSE.md                # BSD-style license
├── README.md                 # Basic project description
└── .gitignore               # Python-focused gitignore (legacy)
```

## Key Components

### 1. External Scripts (PHP)

Both scripts follow a similar pattern for Zabbix Low-Level Discovery (LLD):

#### wireless_clients_lld.php
**Purpose:** Discovers and monitors wireless clients on MikroTik devices

**Command-line Arguments:**
- `$argv[1]`: MikroTik device IP/hostname
- `$argv[2]`: Username
- `$argv[3]`: Password
- `$argv[4]`: Operation mode (0-8)
- `$argv[5]`: MAC address (for modes 1-8)

**Operation Modes:**
- `0`: LLD discovery (returns JSON with wireless clients)
- `1`: Get bytes received for specific MAC
- `2`: Get bytes transmitted for specific MAC
- `3`: Get TX rate (Mbps)
- `4`: Get RX rate (Mbps)
- `5`: Get signal-to-noise ratio
- `6`: Get signal strength channel 0
- `7`: Get signal strength channel 1
- `8`: Get signal strength channel 2

**Key Features:**
- Queries `/interface wireless registration-table` via RouterOS API
- Extracts comprehensive wireless client metrics
- Handles missing client names by using MAC address as fallback (line 33-35)
- Parses comma-separated bytes field for TX/RX data
- Converts rates to Mbps by removing decimal portions

#### firewall_lld.php
**Purpose:** Discovers and monitors firewall rules with statistics

**Command-line Arguments:**
- `$argv[1]`: MikroTik device IP/hostname
- `$argv[2]`: Username
- `$argv[3]`: Password
- `$argv[4]`: Operation mode (0-2)
- `$argv[5]`: Firewall rule ID (for modes 1-2)

**Operation Modes:**
- `0`: LLD discovery (returns JSON with firewall rules)
- `1`: Get bytes for specific rule
- `2`: Get packets for specific rule

**Key Features:**
- Queries `/ip/firewall/filter/print` with stats argument
- Filters out jump, log actions and ppp chain rules (line 13-16)
- Only includes rules with comments for monitoring
- Tracks bytes and packets per firewall rule

**Note:** There's a potential JSON syntax error on lines 44-45 (missing comma between fields)

### 2. Zabbix Template (mikrotik.xml)

**Format:** Zabbix 2.0 XML export format
**Template Name:** Mikrotik
**Applications Defined:**
- Firewall
- Wireless
- Resources

**Key Features:**
- SNMP-based memory monitoring (Total/Used)
- Integration points for external script data
- Uses `{$SNMP_COMMUNITY}` macro for SNMP community string
- 30-second polling intervals
- 90-day history, 365-day trends

## Dependencies

### Required
- **PEAR2_Net_RouterOS**: PHP library for MikroTik RouterOS API communication
  - Not included in repository (must be installed separately)
  - Required path: `PEAR2/Autoload.php`
  - Provides `PEAR2\Net\RouterOS\Client` and `PEAR2\Net\RouterOS\Request` classes

### Environment
- PHP CLI (with shebang `#!/usr/bin/php`)
- Zabbix server/proxy with external scripts support
- Network access from Zabbix to MikroTik devices (API port 8728)
- SNMP access to MikroTik devices (optional, for template features)

## Code Conventions

### PHP Scripts
- **Namespace:** `PEAR2\Net\RouterOS`
- **Shebang:** Scripts start with `#!/usr/bin/php`
- **Error Suppression:** Uses `@` operator liberally to suppress warnings
- **Array Access:** Uses both old-style arrays and modern syntax
- **Output Format:**
  - Mode 0: JSON for Zabbix LLD format `{"data":[...]}`
  - Other modes: Plain text values
- **Naming:**
  - Variables use snake_case: `$bytes_rx`, `$idList`
  - RouterOS arguments use kebab-case: `'mac-address'`, `'signal-to-noise'`

### Macro Format
- Zabbix LLD macros use uppercase with hash: `{#WIRELESSID}`, `{#FIREWALLID}`
- Template macros use dollar sign: `{$SNMP_COMMUNITY}`

## Development Workflow

### Branch Strategy
- Main branch: Default branch (unnamed in current context)
- Feature branches: Follow pattern `claude/claude-md-{session-id}`
- Current branch: `claude/claude-md-mhz3a4lkmrkg1zcu-017HpxFmtfnt1NLKUdg4axPD`

### Git Workflow
1. Always develop on designated feature branch
2. Use descriptive commit messages (see commit history for examples)
3. Push with `git push -u origin <branch-name>`
4. Branch names must start with `claude/` for CI/CD compatibility

### Recent Development History
```
0dd3afa Template v2
34eae33 Firewall LLD to capture bytes / packets
10f1bab Set name to mac address is no name is set
eaf3dda Template v1
37bf9bc Create LICENSE.md
c0f9c49 Initial commit of wireless_clients_lld.php
```

## Testing Guidelines

### Manual Testing PHP Scripts

**Test wireless_clients_lld.php:**
```bash
# Discovery mode
./externalscripts/wireless_clients_lld.php <host> <user> <pass> 0

# Get specific metrics for a MAC address
./externalscripts/wireless_clients_lld.php <host> <user> <pass> 1 AA:BB:CC:DD:EE:FF
```

**Test firewall_lld.php:**
```bash
# Discovery mode
./externalscripts/firewall_lld.php <host> <user> <pass> 0

# Get bytes for a specific rule ID
./externalscripts/firewall_lld.php <host> <user> <pass> 1 *1A
```

### Testing Considerations
- Requires actual MikroTik device or test environment
- Verify JSON output is valid for LLD mode
- Check error handling with invalid credentials
- Test with devices that have no wireless clients/firewall rules
- Validate SNMP community string in template

## Known Issues and Gotchas

1. **JSON Syntax Error:** firewall_lld.php:44-45 appears to be missing a comma between JSON fields
2. **Error Suppression:** Heavy use of `@` operator may hide important errors
3. **Dependency Management:** PEAR2_Net_RouterOS not included; manual installation required
4. **String Parsing:** Uses `explode()` on comma-separated and dot-separated strings; fragile to format changes
5. **Empty Value Handling:** Inconsistent handling of empty values (some print 0, others print nothing)
6. **Python .gitignore:** Project is PHP-based but .gitignore is Python-focused

## Security Considerations

- **Credentials in CLI:** Username and password passed as command-line arguments (visible in process list)
- **No Input Validation:** Direct use of `$argv` without sanitization
- **Plaintext Credentials:** No encryption for stored credentials in Zabbix configuration
- **SNMP Community:** Community string stored as Zabbix macro

**Recommendation:** Consider using Zabbix vault integration for credential management

## Adding New Features

### Adding a New Monitoring Script

1. Create new PHP file in `externalscripts/`
2. Follow existing pattern:
   - Include shebang and namespace
   - Require PEAR2 autoloader
   - Accept: host, user, pass, mode, [identifier] as arguments
   - Implement mode 0 for LLD JSON output
   - Implement additional modes for specific metrics
3. Make executable: `chmod +x externalscripts/your_script.php`
4. Update template XML with discovery rules and item prototypes

### Modifying the Zabbix Template

1. Export changes from Zabbix UI if editing visually
2. Maintain XML structure and version (2.0)
3. Use consistent naming for applications
4. Set appropriate intervals, history, and trend retention
5. Test import on clean Zabbix instance

## Deployment Notes

### Installation Steps
1. Install PEAR2_Net_RouterOS library on Zabbix server/proxy
2. Copy scripts to Zabbix external scripts directory (usually `/usr/lib/zabbix/externalscripts/`)
3. Make scripts executable
4. Import template into Zabbix
5. Configure `{$SNMP_COMMUNITY}` macro
6. Assign template to MikroTik hosts
7. Configure MikroTik credentials in host macros or item parameters

### File Permissions
- Scripts must be executable by zabbix user
- Zabbix process must have read access to PEAR2 library

## AI Assistant Guidelines

### When Modifying PHP Scripts
- Preserve the operation mode switch structure
- Maintain backward compatibility with existing Zabbix items
- Test JSON output format for LLD compliance
- Consider error cases (empty results, connection failures)
- Update CLAUDE.md if adding new modes or arguments

### When Modifying Templates
- Keep XML well-formed and Zabbix 2.0 compatible
- Don't break existing item keys
- Document any new macros required
- Consider upgrade path for existing deployments

### When Adding Features
- Follow existing code patterns for consistency
- Consider MikroTik RouterOS API capabilities
- Think about performance impact of frequent API calls
- Document any new dependencies

### Code Quality Standards
- Fix the JSON syntax error in firewall_lld.php before other modifications
- Reduce error suppression and add proper error handling
- Add input validation for security
- Consider adding PHPDoc comments for maintainability

## Useful Resources

- [MikroTik RouterOS API Documentation](https://wiki.mikrotik.com/wiki/Manual:API)
- [Zabbix Low-Level Discovery Documentation](https://www.zabbix.com/documentation/current/manual/discovery/low_level_discovery)
- [PEAR2_Net_RouterOS Documentation](https://pear2.php.net/)
- Zabbix External Scripts: `/usr/lib/zabbix/externalscripts/`

## Contact and Contribution

**Original Authors:**
- Welby McRoberts <zabbix@whmcr.com>
- Alexei Andreyev
- Contributors: https://github.com/welbymcroberts/zabbix-mikrotik/contributors

**License:** BSD-style (see LICENSE.md)

---

*This CLAUDE.md file was generated on 2025-11-14 for AI assistant guidance. Keep it updated as the project evolves.*
