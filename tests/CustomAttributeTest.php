<?php

namespace Stevebauman\Inventory\Tests;

use Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException;
use Stevebauman\Inventory\Models\CustomAttribute;
use Stevebauman\Inventory\Models\CustomAttributeValue;
use Stevebauman\Inventory\Models\Inventory;

/**
 * Custom Attribute Test
 */
class CustomAttributeTest extends FunctionalTestCase
{
    /*
     *  "Can" tests
     */
    public function test_can_add_custom_string_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Property');

        $this->assertTrue($item->hasCustomAttribute('property'));
        $this->assertEquals('string', $item->getCustomAttribute('property')->value_type);
        $this->assertEquals('string', $item->getCustomAttribute('property')->display_type);
        $this->assertEquals('Property', $item->getCustomAttribute('property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_get_custom_attribute_ignores_attributes_on_other_items()
    {
        $item = $this->newInventory();
        $other = $this->newInventory();

        $item->addCustomAttribute('string', 'Property');
        $foreign = $other->addCustomAttribute('string', 'Foreign Property');

        $this->assertFalse($item->getCustomAttribute($foreign->id));
        $this->assertFalse($item->hasCustomAttribute($foreign->id));
        $this->assertTrue($other->getCustomAttribute($foreign->id) instanceof CustomAttribute);
    }

    public function test_can_add_custom_dropdown_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('dropdown', 'Dropdown Property');

        $this->assertTrue($item->hasCustomAttribute('dropdown_property'));
        $this->assertEquals('string', $item->getCustomAttribute('dropdown_property')->value_type);
        $this->assertEquals('dropdown', $item->getCustomAttribute('dropdown_property')->display_type);
        $this->assertEquals('Dropdown Property', $item->getCustomAttribute('dropdown_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_add_custom_integer_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('integer', 'Integer Property');

        $this->assertTrue($item->hasCustomAttribute('integer_property'));
        $this->assertEquals('num', $item->getCustomAttribute('integer_property')->value_type);
        $this->assertEquals('integer', $item->getCustomAttribute('integer_property')->display_type);
        $this->assertEquals('Integer Property', $item->getCustomAttribute('integer_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_add_custom_decimal_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('decimal', 'Decimal Property');

        $this->assertTrue($item->hasCustomAttribute('decimal_property'));
        $this->assertEquals('num', $item->getCustomAttribute('decimal_property')->value_type);
        $this->assertEquals('decimal', $item->getCustomAttribute('decimal_property')->display_type);
        $this->assertEquals('Decimal Property', $item->getCustomAttribute('decimal_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_add_custom_currency_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('currency', 'Currency Property');

        $this->assertTrue($item->hasCustomAttribute('currency_property'));
        $this->assertEquals('num', $item->getCustomAttribute('currency_property')->value_type);
        $this->assertEquals('currency', $item->getCustomAttribute('currency_property')->display_type);
        $this->assertEquals('Currency Property', $item->getCustomAttribute('currency_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_add_custom_date_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('date', 'Date Property');

        $this->assertTrue($item->hasCustomAttribute('date_property'));
        $this->assertEquals('date', $item->getCustomAttribute('date_property')->value_type);
        $this->assertEquals('date', $item->getCustomAttribute('date_property')->display_type);
        $this->assertEquals('Date Property', $item->getCustomAttribute('date_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_add_custom_time_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('time', 'Time Property');

        $this->assertTrue($item->hasCustomAttribute('time_property'));
        $this->assertEquals('date', $item->getCustomAttribute('time_property')->value_type);
        $this->assertEquals('Time Property', $item->getCustomAttribute('time_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_add_custom_long_text_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('longText', 'Long Text Property');

        $this->assertTrue($item->hasCustomAttribute('long_text_property'));
        $this->assertEquals('string', $item->getCustomAttribute('long_text_property')->value_type);
        $this->assertEquals('longText', $item->getCustomAttribute('long_text_property')->display_type);
        $this->assertEquals('Long Text Property', $item->getCustomAttribute('long_text_property')->display_name);
        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_can_set_string_custom_attribute_value_by_id()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Property');

        $item->setCustomAttribute($attr->id, 'this is a value');

        $this->assertEquals('this is a value', $item->getCustomAttributeValue('property'));
    }

    public function test_can_set_string_custom_attribute_value_by_name()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Property');

        $item->setCustomAttribute($attr->name, 'this is a value');

        $this->assertEquals('this is a value', $item->getCustomAttributeValue('property'));
    }

    public function test_can_set_string_custom_attribute_value_by_model()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Property');

        $item->setCustomAttribute($attr, 'this is a value');

        $this->assertEquals('this is a value', $item->getCustomAttributeValue('property'));
    }

    public function test_can_set_number_custom_attribute_value()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('integer', 'Number Property');

        $item->setCustomAttribute($attr->id, 42);

        $this->assertEquals(42, $item->getCustomAttributeValue('number_property'));
    }

    public function test_can_set_date_custom_attribute_value()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('date', 'Date Property');

        $date = getdate();

        $dateFormatted = $date['year'].'-'.$date['mon'].'-'.$date['mday'];

        $item->setCustomAttribute($attr->id, $dateFormatted);

        $this->assertEquals(strtotime($dateFormatted), strtotime($item->getCustomAttributeValue('date_property')));
    }

    public function test_can_set_date_custom_attribute_value_with_string_year_first()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('date', 'Date Prop Again');

        // For some reason, 1970-01-01 does not work.  Oh well.
        $date = '1970-01-02';

        $item->setCustomAttribute($attr->id, $date);

        $this->assertEquals(strtotime($date), strtotime($item->getCustomAttributeValue('date_prop_again')));
    }

    public function test_can_set_date_custom_attribute_value_with_timestamp()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('time', 'Time Property');

        $time = time();

        $item->setCustomAttribute($attr->id, $time);

        $this->assertEquals($time, strtotime($item->getCustomAttributeValue('time_property')));
    }

    public function test_can_remove_custom_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Property');

        $this->assertTrue($item->removeCustomAttribute('property'));

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->getCustomAttributeValue('property');

        $attributes = $item->getCustomAttributes();

        $this->assertFalse($attributes->contains($attr));
    }

    public function test_cannot_remove_non_existent_custom_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Property');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->removeCustomAttribute('not a property');

        $this->assertTrue($item->getCustomAttributes()->contains($attr));
    }

    public function test_cannot_get_default_of_non_existent_custom_attribute()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');
        $this->expectExceptionMessage('Could not get custom attribute with key "not a property"');

        $item->getCustomAttributeDefault('not a property');
    }

    public function test_cannot_add_same_attribute_twice()
    {
        $item = $this->newInventory();

        $item->addCustomAttribute('string', 'String Property');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('string', 'String Property');
    }

    public function test_cannot_set_new_custom_attribute_value_without_a_type()
    {
        $attr = $this->newInventory()->addCustomAttribute('string', 'Untyped Property');
        $attr->value_type = '';
        $attr->save();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');
        $this->expectExceptionMessage('Can not create a value for custom attribute "untyped_property" without a type');

        $this->newInventory()->setCustomAttribute($attr, 'value');
    }

    public function test_can_add_existing_attribute_to_item()
    {
        $item1 = $this->newInventory();
        $item2 = $this->newInventory();

        $attr1 = $item1->addCustomAttribute('string', 'String Property');
        $attr2 = $item1->addCustomAttribute('integer', 'Integer Property');

        $attr3 = $item2->addCustomAttribute('string', 'String Property');

        $this->assertEquals('String Property', $item2->getCustomAttribute('string_property')->display_name);
        $this->assertNotEquals($attr1->id, $attr2->id);
        $this->assertEquals($attr1->id, $attr3->id);
    }

    public function test_can_add_custom_attribute_with_default()
    {
        $item = $this->newInventory();

        $item->addCustomAttribute('string', 'Fresh Property', 'default value');

        $this->assertEquals('default value', $item->getCustomAttributeValue('fresh_property'));
    }

    public function test_can_add_default_to_existing_custom_attribute()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'New Property');

        $this->assertFalse($attr->has_default);

        $item->setCustomAttributeDefault($attr, 'default value');

        $this->assertEquals('default value', $item->getCustomAttributeDefault($attr->id));

        $this->assertTrue($attr->has_default);
    }

    public function test_can_change_custom_attribute_value_with_default()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('date', 'Date Property', '22-2-2');

        $this->assertEquals(strtotime('22-2-2'), strtotime($item->getCustomAttributeValue($attr->id)));

        $item->setCustomAttribute($attr->id, '33-3-3');

        $this->assertEquals(strtotime('33-3-3'), strtotime($item->getCustomAttributeValue($attr->id)));
        $this->assertEquals(strtotime('22-2-2'), strtotime($item->getCustomAttributeDefault($attr->id)));
    }

    public function test_can_change_custom_attribute_default_value()
    {
        $item = $this->newInventory();

        $item->addCustomAttribute('integer', 'Number Property', 10);

        $item->setCustomAttributeDefault('number_property', 42);

        $this->assertEquals(42, $item->getCustomAttributeDefault('number_property'));
    }

    public function test_can_remove_custom_attribute_default_value()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('integer', 'A further number for testing', 20);

        $item->removeCustomAttributeDefault($attr);

        $this->assertNull($item->getCustomAttributeDefault('a_further_number_for_testing'));
    }

    public function test_cannot_set_default_for_custom_attribute_the_item_does_not_have()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidCustomAttributeException::class);
        $this->expectExceptionMessage('"nope"');

        $item->setCustomAttributeDefault('nope', 'default value');
    }

    public function test_cannot_remove_default_for_custom_attribute_the_item_does_not_have()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidCustomAttributeException::class);
        $this->expectExceptionMessage('"nope"');

        $item->removeCustomAttributeDefault('nope');
    }

    public function test_can_add_required_custom_attribute()
    {
        $item = $this->newInventory();

        // fourth argument should be 'required' field
        $attr = $item->addCustomAttribute('integer', 'Required Number Property', 42, true);

        $this->assertTrue($attr->required);
    }

    public function test_can_add_custom_attribute_with_regex_rule()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Freshest String Prop', 'def', false, '/s{1}/', 'Should have one \'s\'');

        $this->assertEquals('/s{1}/', $item->getCustomAttribute($attr)->rule);

        // If given a regex rule, it should also have a human-readable description of that rule
        $this->assertEquals('Should have one \'s\'', $item->getCustomAttribute($attr)->rule_desc);
    }

    public function test_can_add_existing_custom_attribute_to_new_inventory_item_by_id()
    {
        $item1 = $this->newInventory();

        $attr = $item1->addCustomAttribute('string', 'Newest Property as of right now');

        $item2 = $this->newInventory();

        $item2->setCustomAttribute($attr->id, 'Another value');

        $this->assertEquals('Another value', $item2->getCustomAttributeValue($attr));
    }

    public function test_can_add_existing_custom_attribute_to_new_inventory_item_by_name()
    {
        $item1 = $this->newInventory();

        $attr = $item1->addCustomAttribute('string', 'Newest Property as of right now');

        $item2 = $this->newInventory();

        $attr2 = $item2->setCustomAttribute($attr->name, 'Another value');

        $this->assertEquals('Another value', $item2->getCustomAttributeValue($attr));
    }

    public function test_can_add_existing_custom_attribute_to_new_inventory_item_by_model()
    {
        $item1 = $this->newInventory();

        $attr = $item1->addCustomAttribute('string', 'Newest Property as of right now');

        $item2 = $this->newInventory();

        $item2->setCustomAttribute($attr, 'Another value');

        $this->assertEquals('Another value', $item2->getCustomAttributeValue($attr));
    }

    public function test_can_get_all_custom_attributes_for_an_inventory_item()
    {
        $item = $this->newInventory();

        $attr1 = $item->addCustomAttribute('string', 'A fresh as heck property');
        $item->setCustomAttribute($attr1, 'string value');

        $attr2 = $item->addCustomAttribute('integer', 'Another super fresh prop but numeric this time');
        $item->setCustomAttribute($attr2, 42);

        $attr3 = $item->addCustomAttribute('date', 'The time and day of these most freshest of properties');
        $item->setCustomAttribute($attr3, '3-1-2021');

        $allAttrs = $item->getCustomAttributes();
        $allAttrVals = $item->getCustomAttributeValues();

        $this->assertCount(3, $allAttrs);
        $this->assertCount(3, $allAttrVals);
        $this->assertEquals($allAttrVals['a_fresh_as_heck_property'], 'string value');
        $this->assertEquals($allAttrVals['another_super_fresh_prop_but_numeric_this_time'], 42);
        $this->assertEquals(strtotime($allAttrVals['the_time_and_day_of_these_most_freshest_of_properties']), strtotime('3-1-2021'));
    }

    public function test_can_query_inventory_with_custom_attribute_values()
    {
        $item = $this->newInventory();
        $attr = $item->addCustomAttribute('string', 'The newest property around');
        $item->setCustomAttribute($attr, 'a value');

        $q = Inventory::with('customAttributeValues')->where('inventories.id', $item->id);

        $results = $q->get();

        $first = $results->first();

        $this->assertEquals($first->toArray()['custom_attribute_values'][0]['string_val'], 'a value');
    }

    public function test_can_query_custom_attribute_values_with_inventory()
    {
        $item = $this->newInventory();
        $attr = $item->addCustomAttribute('string', 'Even newer than that');
        $item->setCustomAttribute($attr, 'value again');

        $q = CustomAttributeValue::with('inventories')->where('custom_attribute_values.custom_attribute_id', $attr->id);

        $results = $q->get();

        $first = $results->first();

        // Note that since this is a many-to-one relationship (belongsTo), the
        // 'inventories' key contains only the single model, as opposed to the previous
        // test, where the 'custom_attribute_values' key contains many models.
        $this->assertEquals($first->toArray()['inventories']['id'], $item->id);
    }

    /*
     *  "Cannot" tests
     */

    public function test_cannot_add_custom_attribute_with_invalid_regex_rule()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('string', 'Another Fresh String Prop', 'def', false, '/\/', 'description');
    }

    public function test_cannot_add_custom_attribute_with_regex_but_no_rule_description()
    {
        $item = $this->newInventory();

        $this->expectException('Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('string', 'Freshest String Around', 'default', false, '/s/');
    }

    public function test_cannot_give_long_text_custom_attribute_regex_rule()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('longText', 'Freshest Longest Text I\'ve seen', 'default', false, '/test/', 'rule description');
    }

    public function test_cannot_create_custom_attribute_with_invalid_type()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('bad type', 'Bad Property');
    }

    public function test_cannot_add_custom_attribute_with_same_name_and_type_as_existing()
    {
        $item = $this->newInventory();

        $item->addCustomAttribute('string', 'Prop');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('string', 'Prop');
    }

    public function test_cannot_add_custom_attribute_with_same_name_and_different_type_as_existing()
    {
        $item = $this->newInventory();

        $item->addCustomAttribute('string', 'Prop');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('integer', 'Prop');
    }

    public function test_cannot_set_required_custom_attribute_to_null()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('string', 'Required String Property', 'a million', true);

        $this->expectException('\Stevebauman\Inventory\Exceptions\RequiredCustomAttributeException');

        $item->setCustomAttribute($attr->id, null);
    }

    public function test_cannot_get_value_of_nonexistent_custom_attribute()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->getCustomAttributeValue('not an attribute even a little');
    }

    public function test_cannot_get_default_value_of_nonexistent_custom_attribute()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->getCustomAttributeDefault('not an attribute at all');
    }

    public function test_cannot_create_numeric_custom_attribute_with_invalid_default()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('integer', 'Number Property', 'not a number');
    }

    public function test_cannot_create_date_custom_attribute_with_invalid_default()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('date', 'Date Property', 'not a date');
    }

    public function test_cannot_create_time_custom_attribute_with_invalid_default()
    {
        $item = $this->newInventory();

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->addCustomAttribute('time', 'Time Property', 'not a time');
    }

    public function test_cannot_set_numeric_custom_attribute_with_invalid_value()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('integer', 'Number Property');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->setCustomAttribute($attr->id, 'not a number');
    }

    public function test_cannot_set_date_custom_attribute_with_invalid_value()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('date', 'Date Property');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->setCustomAttribute($attr->id, 'not a date');
    }

    public function test_cannot_set_time_custom_attribute_with_invalid_value()
    {
        $item = $this->newInventory();

        $attr = $item->addCustomAttribute('time', 'Time Property');

        $this->expectException('\Stevebauman\Inventory\Exceptions\InvalidCustomAttributeException');

        $item->setCustomAttribute($attr->id, 'not a time');
    }

    public function test_date_attribute_default_that_is_not_a_date_throws()
    {
        $item = $this->newInventory();

        $this->expectException(InvalidCustomAttributeException::class);
        $this->expectExceptionMessage('"array" is an invalid date value');

        $item->addCustomAttribute('date', 'Bad Date', ['2026-01-01']);
    }
}
