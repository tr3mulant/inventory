# Inventory

[![CI](https://github.com/tr3mulant/inventory/actions/workflows/test.yml/badge.svg?branch=main)](https://github.com/tr3mulant/inventory/actions/workflows/test.yml?query=branch%3Amain)

Fork of [stevebauman/inventory](https://github.com/stevebauman/inventory) via [dvicklund/inventory](https://github.com/dvicklund/inventory). The `Stevebauman\Inventory` namespace is kept for compatibility.

## Index

<ul>
    <li>
        <a href="#description">Description</a>
        <ul>
            <li><a href="#requirements">Requirements</a></li>
            <li><a href="#benefits">Benefits</a></li>
        </ul>
    </li>
    <li>
        <a href="docs/INSTALLATION.md">Installation</a>
        <ul>
            <li>
                <a href="docs/INSTALLATION.md#customize-installation">Customize Installation</a>
                <ul>
                    <li><a href="docs/INSTALLATION.md#i-dont-need-to-customize-my-models">I don't need to customize my models</a></li>
                    <li><a href="docs/INSTALLATION.md#i-want-to-customize-my-models">I need to customize my models</a></li>
                </ul>
            </li>
        </ul>
    </li>
    <li>
        <a href="docs/UPDATES.md">Updates</a>
        <ul>
            <li><a href="docs/UPDATES.md#updating-from-4x-to-50">Updating from 4.x to 5.0</a></li>
        </ul>
    </li>
    <li>
        <a href="docs/USAGE.md">Usage</a>
        <ul>
            <li><a href="docs/USAGE.md#asking-questions">Asking Questions</a></li>
            <li><a href="docs/USAGE.md#sku-generation">SKU Generation</a></li>
            <li><a href="docs/USAGE.md#suppliers">Suppliers</a></li>
            <li><a href="docs/TRANSACTIONS.md">Transactions</a></li>
            <li><a href="docs/VARIANTS.md">Variants</a></li>
            <li><a href="docs/ASSEMBLIES.md">Assemblies (BoM)</a></li>
            <li><a href="docs/EVENTS.md">Events</a></li>
            <li><a href="docs/USAGE.md#exceptions">Exceptions</a></li>
            <li><a href="docs/USAGE.md#auth-integration">Auth Integration</a></li>
            <li><a href="docs/USAGE.md#misc-functions-and-uses">Misc Functions and Uses</a></li>
        </ul>
    </li>
</ul>

## Description

Inventory is a fully tested, PSR compliant Laravel inventory solution. It provides the basics of inventory management using Eloquent such as:

- Inventory Item management
- Inventory Item Variant management
- Inventory Stock management (per location)
- Inventory Stock movement tracking
- Inventory SKU generation
- Inventory Assembly management (Bill of Materials)
- Inventory Bundle management
- Inventory Supplier management
- Inventory Transaction management
- Inventory Custom Attributes

All movements, stocks and inventory items are automatically given the current logged in user's ID. All inventory actions
such as puts/removes/creations are covered by Laravel's built in database transactions. If any exception occurs
during an inventory change, it will be rolled back automatically.

Depending on your needs, you may use the built in traits for customizing and creating your own models, or
you can simply use the built in models.

### Requirements

- PHP 8.3–8.5
- Laravel 13
- A `users` database table
- Optional: Laravel's Auth, Sentry or Sentinel if you need automatic accountability

If you need another Auth driver supported, please send a pull request or create an issue.

### Benefits

If you're using the traits from this package to customize your install, that means you have complete flexibility over your own
models, methods (excluding relationship names/type), database tables, property names, and attributes. You can set your
own base model, and if you don't like the way a method is performed just override it.

Sit back and relax, it's nice to have control.
