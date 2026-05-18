# Contributing to NexusGuard

Thank you for your interest in contributing! NexusGuard is a free, open-source WordPress plugin built by [The Vitamin Shots](https://thevitaminshots.com/plugins).

---

## How to Contribute

### Reporting Bugs

1. Check [existing issues](https://github.com/thevitaminshots/nexus-guard-for-woocommerce/issues) first
2. Open a new issue using the **Bug Report** template
3. Include: WordPress version, WooCommerce version, PHP version, and steps to reproduce

### Suggesting Features

Open a [Discussion](https://github.com/thevitaminshots/nexus-guard-for-woocommerce/discussions) or use the **Feature Request** issue template.

### Submitting Code

1. Fork the repository
2. Create a branch: `git checkout -b feature/your-feature-name`
3. Follow WordPress coding standards (WPCS)
4. Test with WordPress 5.8+ and WooCommerce 6.0+
5. Commit with a clear message: `Add: description` / `Fix: description` / `Update: description`
6. Open a Pull Request against the `main` branch

### Updating Threshold Data

If a state changes its nexus threshold, open a PR editing `includes/data-thresholds.php` with:
- The new threshold value
- Source link (state revenue department or TaxJar/Avalara announcement)
- Effective date

---

## Code Standards

- Follow [WordPress PHP Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/)
- All output must be escaped: `esc_html()`, `esc_attr()`, `esc_url()`
- All DB queries must use `$wpdb->prepare()`
- All user input must be sanitized: `sanitize_text_field()`, `sanitize_email()`, `absint()`
- Nonces required on all form submissions and AJAX requests

---

## License

By contributing, you agree your contributions will be licensed under GPL-2.0-or-later.
