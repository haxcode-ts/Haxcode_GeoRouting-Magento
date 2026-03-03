# Integration Example for Porsche Theme

This document shows how to integrate the Geo Routing store switcher into your Magento 2 theme.

## Adding Store Switcher to Header

### Method 1: Using Data Attribute (Recommended)

Add this code to your header template:
`app/design/frontend/Mgs/porsche/Magento_Theme/templates/html/header.phtml`

```html
<!-- Store Switcher Dropdown -->
<div class="store-switcher">
    <div class="switcher store-switcher-dropdown">
        <label for="store-switcher-select">
            <span><?= $block->escapeHtml(__('Store')) ?>:</span>
        </label>
        <select id="store-switcher-select" class="switcher-select">
            <option value=""><?= $block->escapeHtml(__('Select Store')) ?></option>
            <option value="default" <?= ($block->getStoreCode() == 'default') ? 'selected' : '' ?>>
                <?= $block->escapeHtml(__('United States (USD)')) ?>
            </option>
            <option value="ca" <?= ($block->getStoreCode() == 'ca') ? 'selected' : '' ?>>
                <?= $block->escapeHtml(__('Canada (CAD)')) ?>
            </option>
        </select>
    </div>
</div>

<script type="text/javascript">
require(['jquery', 'Haxcode_GeoRouting/js/georouting'], function($, georouting) {
    $('#store-switcher-select').on('change', function() {
        var storeCode = $(this).val();
        if (storeCode) {
            georouting.showManualSwitchPopup(storeCode);
        }
    });
});
</script>

<style>
.store-switcher {
    display: inline-block;
    margin-left: 20px;
}

.store-switcher label {
    margin-right: 5px;
}

.store-switcher-select {
    padding: 5px 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
}
</style>
```

### Method 2: Using Links with Data Attributes

```html
<!-- Store Switcher Links -->
<div class="store-switcher-links">
    <span><?= $block->escapeHtml(__('Store')) ?>:</span>
    <a href="#"
       data-georouting-store="default"
       class="store-link <?= ($block->getStoreCode() == 'default') ? 'active' : '' ?>">
        <?= $block->escapeHtml(__('US')) ?>
    </a>
    <span>|</span>
    <a href="#"
       data-georouting-store="ca"
       class="store-link <?= ($block->getStoreCode() == 'ca') ? 'active' : '' ?>">
        <?= $block->escapeHtml(__('CA')) ?>
    </a>
</div>

<style>
.store-switcher-links {
    display: inline-block;
    margin-left: 20px;
}

.store-link {
    padding: 5px 10px;
    text-decoration: none;
    color: #333;
}

.store-link.active {
    font-weight: bold;
    color: #000;
}

.store-link:hover {
    text-decoration: underline;
}
</style>
```

### Method 3: Using Flag Icons

```html
<!-- Store Switcher with Flags -->
<div class="store-switcher-flags">
    <a href="#"
       data-georouting-store="default"
       class="store-flag <?= ($block->getStoreCode() == 'default') ? 'active' : '' ?>"
       title="<?= $block->escapeHtml(__('United States (USD)')) ?>">
        <img src="<?= $block->getViewFileUrl('images/flags/us.png') ?>"
             alt="<?= $block->escapeHtml(__('US Flag')) ?>" />
        <span>USD</span>
    </a>
    <a href="#"
       data-georouting-store="ca"
       class="store-flag <?= ($block->getStoreCode() == 'ca') ? 'active' : '' ?>"
       title="<?= $block->escapeHtml(__('Canada (CAD)')) ?>">
        <img src="<?= $block->getViewFileUrl('images/flags/ca.png') ?>"
             alt="<?= $block->escapeHtml(__('CA Flag')) ?>" />
        <span>CAD</span>
    </a>
</div>

<style>
.store-switcher-flags {
    display: inline-flex;
    gap: 10px;
    margin-left: 20px;
}

.store-flag {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 5px;
    text-decoration: none;
    color: #333;
    opacity: 0.6;
    transition: opacity 0.3s;
}

.store-flag:hover,
.store-flag.active {
    opacity: 1;
}

.store-flag img {
    width: 30px;
    height: 20px;
    margin-bottom: 3px;
}

.store-flag span {
    font-size: 12px;
}
</style>
```

## Integration into Modern Header

If you're using the modern header from `modern-header.phtml`, add the store switcher after the search bar:

```html
<!-- In app/design/frontend/Mgs/porsche/Magento_Theme/templates/html/modern-header.phtml -->

<!-- After the search section -->
<div class="header-actions">
    <!-- Existing actions (account, wishlist, cart) -->
    ...

    <!-- Add Store Switcher -->
    <div class="store-switcher-wrapper">
        <?= $block->getLayout()
            ->createBlock('Magento\Framework\View\Element\Template')
            ->setTemplate('Haxcode_GeoRouting::store-switcher.phtml')
            ->toHtml()
        ?>
    </div>
</div>
```

Then create the template file:
`app/design/frontend/Mgs/porsche/Haxcode_GeoRouting/templates/store-switcher.phtml`

```php
<?php
/**
 * Store Switcher Template for Porsche Theme
 * @var \Magento\Framework\View\Element\Template $block
 */
$currentStoreCode = $block->getStore()->getCode();
?>
<div class="custom-store-switcher">
    <button type="button" class="switcher-trigger" aria-label="<?= $block->escapeHtmlAttr(__('Switch Store')) ?>">
        <span class="current-store"><?= $currentStoreCode == 'ca' ? 'CAD' : 'USD' ?></span>
        <svg class="arrow-down" width="10" height="6" viewBox="0 0 10 6">
            <path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="2" fill="none"/>
        </svg>
    </button>
    <div class="switcher-dropdown">
        <a href="#"
           data-georouting-store="default"
           class="dropdown-item <?= $currentStoreCode == 'default' ? 'active' : '' ?>">
            <span class="flag">🇺🇸</span>
            <span class="store-name">United States</span>
            <span class="currency">(USD)</span>
        </a>
        <a href="#"
           data-georouting-store="ca"
           class="dropdown-item <?= $currentStoreCode == 'ca' ? 'active' : '' ?>">
            <span class="flag">🇨🇦</span>
            <span class="store-name">Canada</span>
            <span class="currency">(CAD)</span>
        </a>
    </div>
</div>

<script type="text/javascript">
require(['jquery'], function($) {
    // Toggle dropdown
    $('.switcher-trigger').on('click', function(e) {
        e.preventDefault();
        $(this).closest('.custom-store-switcher').toggleClass('open');
    });

    // Close dropdown when clicking outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.custom-store-switcher').length) {
            $('.custom-store-switcher').removeClass('open');
        }
    });
});
</script>

<style>
.custom-store-switcher {
    position: relative;
    display: inline-block;
}

.switcher-trigger {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 8px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background: white;
    cursor: pointer;
    font-size: 14px;
}

.switcher-trigger:hover {
    border-color: #000;
}

.switcher-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 5px;
    min-width: 200px;
    background: white;
    border: 1px solid #ccc;
    border-radius: 4px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    display: none;
    z-index: 1000;
}

.custom-store-switcher.open .switcher-dropdown {
    display: block;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    text-decoration: none;
    color: #333;
    transition: background-color 0.2s;
}

.dropdown-item:hover {
    background-color: #f5f5f5;
}

.dropdown-item.active {
    background-color: #f0f0f0;
    font-weight: 600;
}

.dropdown-item .flag {
    font-size: 20px;
}

.dropdown-item .currency {
    margin-left: auto;
    color: #666;
    font-size: 12px;
}
</style>
```

## Testing the Integration

1. **Enable the module**:
   ```bash
   php bin/magento module:enable Haxcode_GeoRouting
   php bin/magento setup:upgrade
   php bin/magento cache:flush
   ```

2. **Configure the module**:
   - Go to Stores → Configuration → Haxcode → Geo Routing
   - Enable Geo Routing
   - Set Canada Store Code: `ca`
   - Set Default Store Code: `default`
   - Save configuration

3. **Test manual switching**:
   - Click on the store switcher
   - You should see a confirmation popup
   - After confirming, you should be redirected to the selected store

4. **Test geo-redirect**:
   - Clear your cookies
   - Use a VPN or proxy to simulate Canada/US location
   - Visit the site and verify automatic redirect

## Troubleshooting

### Switcher not showing popup
- Clear static content: `php bin/magento setup:static-content:deploy`
- Check browser console for errors
- Verify RequireJS is loading correctly

### Styles not applying
- Make sure to deploy static content after adding CSS
- Check for CSS conflicts with theme
- Use browser inspector to debug

## Need Help?
Contact Haxcode support: support@haxcode.com
