/**
 * Novera Commerce — Runtime JS Plugin Bundle (Zero-Node cPanel compatible).
 * Registers Commerce widgets (Product Gallery, Price, Add-to-Cart, Mini-Cart) into Core's Runtime Plugin Host.
 */
(function registerNoveraCommerceBlocks() {
    const sdk = window.__NOVERA_BUILDER__;
    if (!sdk) {
        return;
    }

    sdk.registerSlot('sidebar.panels', {
        id: 'novera-commerce-widgets-panel',
        source: 'novera/commerce',
        component: () => null,
    });
})();
