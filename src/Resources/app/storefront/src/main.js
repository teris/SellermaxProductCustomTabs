import SellermaxAnchorNavigation from './sellermax-anchor-navigation.plugin';

const PluginManager = window.PluginManager;

PluginManager.register(
    'SellermaxAnchorNavigation',
    SellermaxAnchorNavigation,
    '[data-sellermax-anchor-navigation="true"]',
);
