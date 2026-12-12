<?php
/**
 * CRM Masters Config — Org + Location masters
 */

function getMastersConfig()
{
    return [
        'departments' => [
            'key'          => 'departments',
            'title'        => 'Department Master',
            'singular'     => 'Department',
            'table'        => 'master_departments',
            'folder'       => 'departments',
            'icon'         => 'fa-sitemap',
            'color'        => '#0EA5E9',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Department'],
                ['key' => 'code', 'label' => 'Code'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Department Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1, 'help' => 'e.g. HR, SALES'],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Department name / code'],
            ],
        ],
        'designations' => [
            'key'          => 'designations',
            'title'        => 'Designation Master',
            'singular'     => 'Designation',
            'table'        => 'master_designations',
            'folder'       => 'designations',
            'icon'         => 'fa-id-badge',
            'color'        => '#F59E0B',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Designation'],
                ['key' => 'department_id', 'label' => 'Department', 'fk_table' => 'departments'],
            ],
            'fields' => [
                ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'departments', 'bind' => 'int'],
                ['name' => 'name', 'label' => 'Designation Name', 'type' => 'text', 'required' => true, 'span' => 2],
            ],
            'filters' => [
                ['name' => 'department_id', 'label' => 'Department', 'type' => 'select', 'options_from' => 'departments'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Designation name'],
            ],
        ],
        'countries' => [
            'key'          => 'countries',
            'title'        => 'Country Master',
            'singular'     => 'Country',
            'table'        => 'master_countries',
            'folder'       => 'countries',
            'icon'         => 'fa-globe',
            'color'        => '#0F766E',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Country'],
                ['key' => 'code', 'label' => 'Code'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Country Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1, 'help' => 'e.g. IN, US'],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Country name / code'],
            ],
        ],
        'states' => [
            'key'          => 'states',
            'title'        => 'State Master',
            'singular'     => 'State',
            'table'        => 'master_states',
            'folder'       => 'states',
            'icon'         => 'fa-map',
            'color'        => '#2563EB',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'State'],
                ['key' => 'country_id', 'label' => 'Country', 'fk_table' => 'countries'],
            ],
            'fields' => [
                ['name' => 'country_id', 'label' => 'Country', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'countries', 'bind' => 'int'],
                ['name' => 'name', 'label' => 'State Name', 'type' => 'text', 'required' => true, 'span' => 2],
            ],
            'filters' => [
                ['name' => 'country_id', 'label' => 'Country', 'type' => 'select', 'options_from' => 'countries'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'State name'],
            ],
        ],
        'cities' => [
            'key'          => 'cities',
            'title'        => 'City Master',
            'singular'     => 'City',
            'table'        => 'master_cities',
            'folder'       => 'cities',
            'icon'         => 'fa-city',
            'color'        => '#7C3AED',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'City'],
                ['key' => 'state_id', 'label' => 'State', 'fk_table' => 'states'],
                ['key' => '_country', 'label' => 'Country'],
            ],
            'fields' => [
                ['name' => 'state_id', 'label' => 'State', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'states', 'bind' => 'int'],
                ['name' => 'name', 'label' => 'City Name', 'type' => 'text', 'required' => true, 'span' => 2],
            ],
            'filters' => [
                ['name' => 'country_id', 'label' => 'Country', 'type' => 'select', 'options_from' => 'countries'],
                ['name' => 'state_id', 'label' => 'State', 'type' => 'select', 'options_from' => 'states', 'parent' => 'country_id', 'parent_key' => 'country_id'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'City name'],
            ],
        ],
        'areas' => [
            'key'          => 'areas',
            'title'        => 'Area Master',
            'singular'     => 'Area',
            'table'        => 'master_areas',
            'folder'       => 'areas',
            'icon'         => 'fa-location-dot',
            'color'        => '#DB2777',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Area'],
                ['key' => 'city_id', 'label' => 'City', 'fk_table' => 'cities'],
                ['key' => '_state', 'label' => 'State'],
                ['key' => '_country', 'label' => 'Country'],
            ],
            'fields' => [
                ['name' => 'city_id', 'label' => 'City', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'cities', 'bind' => 'int'],
                ['name' => 'name', 'label' => 'Area Name', 'type' => 'text', 'required' => true, 'span' => 2],
            ],
            'filters' => [
                ['name' => 'country_id', 'label' => 'Country', 'type' => 'select', 'options_from' => 'countries'],
                ['name' => 'state_id', 'label' => 'State', 'type' => 'select', 'options_from' => 'states', 'parent' => 'country_id', 'parent_key' => 'country_id'],
                ['name' => 'city_id', 'label' => 'City', 'type' => 'select', 'options_from' => 'cities', 'parent' => 'state_id', 'parent_key' => 'state_id'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Area name'],
            ],
        ],
        'inquiry_statuses' => [
            'key'             => 'inquiry_statuses',
            'title'           => 'Inquiry Status Master',
            'singular'        => 'Inquiry Status',
            'hide_in_sidebar' => true,
            'table'        => 'master_inquiry_statuses',
            'folder'       => 'inquiry_statuses',
            'icon'         => 'fa-tags',
            'color'        => '#e08a0a',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Status'],
                ['key' => 'color', 'label' => 'Color'],
                ['key' => 'is_default', 'label' => 'Default'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Status Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'color', 'label' => 'Color', 'type' => 'color', 'required' => false, 'span' => 1, 'help' => 'Badge color'],
                ['name' => 'is_default', 'label' => 'Default for new Inquiry', 'type' => 'checkbox', 'required' => false, 'span' => 1,
                    'help' => 'Checked status auto-selects on Add Inquiry'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Status name'],
            ],
        ],
        'follow_up_statuses' => [
            'key'             => 'follow_up_statuses',
            'title'           => 'Follow Up Status Master',
            'singular'        => 'Follow Up Status',
            'hide_in_sidebar' => true,
            'table'        => 'master_follow_up_statuses',
            'folder'       => 'follow_up_statuses',
            'icon'         => 'fa-clock-rotate-left',
            'color'        => '#0EA5E9',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Status'],
                ['key' => 'color', 'label' => 'Color'],
                ['key' => 'is_default', 'label' => 'Default'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Status Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'color', 'label' => 'Color', 'type' => 'color', 'required' => false, 'span' => 1, 'help' => 'Badge color'],
                ['name' => 'is_default', 'label' => 'Default for new Inquiry', 'type' => 'checkbox', 'required' => false, 'span' => 1,
                    'help' => 'Checked status auto-selects on Add Inquiry'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Status name'],
            ],
        ],
        'inquiry_sources' => [
            'key'             => 'inquiry_sources',
            'title'           => 'Source of Inquiry Master',
            'singular'        => 'Source of Inquiry',
            'hide_in_sidebar' => true,
            'table'        => 'master_inquiry_sources',
            'folder'       => 'inquiry_sources',
            'icon'         => 'fa-bullhorn',
            'color'        => '#EA580C',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Source'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'color', 'label' => 'Color'],
                ['key' => 'is_default', 'label' => 'Default'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Source Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1, 'help' => 'e.g. WEB, REF'],
                ['name' => 'color', 'label' => 'Color', 'type' => 'color', 'required' => false, 'span' => 1, 'help' => 'Badge color'],
                ['name' => 'is_default', 'label' => 'Default for new Inquiry', 'type' => 'checkbox', 'required' => false, 'span' => 1,
                    'help' => 'Checked source auto-selects on Add Inquiry'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Source name / code'],
            ],
        ],
        'follow_up_reasons' => [
            'key'             => 'follow_up_reasons',
            'title'           => 'Follow Up Reason Master',
            'singular'        => 'Follow Up Reason',
            'hide_in_sidebar' => true,
            'table'        => 'master_follow_up_reasons',
            'folder'       => 'follow_up_reasons',
            'icon'         => 'fa-comment-dots',
            'color'        => '#8B5CF6',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Reason'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Reason Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Reason name'],
            ],
        ],
        'customer_types' => [
            'key'             => 'customer_types',
            'title'           => 'Customer Type Master',
            'singular'        => 'Customer Type',
            'hide_in_sidebar' => true,
            'table'        => 'master_customer_types',
            'folder'       => 'customer_types',
            'icon'         => 'fa-user-tag',
            'color'        => '#0D9488',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Customer Type'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Customer Type Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1, 'help' => 'e.g. RETAIL, DEALER'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Type name / code'],
            ],
        ],
        'terms_conditions' => [
            'key'          => 'terms_conditions',
            'title'        => 'Terms & Conditions Master',
            'singular'     => 'Terms & Conditions',
            'table'        => 'master_terms_conditions',
            'folder'       => 'terms_conditions',
            'icon'         => 'fa-file-contract',
            'color'        => '#B45309',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Title'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Title', 'type' => 'text', 'required' => true, 'span' => 2, 'help' => 'Short name for template list'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
                ['name' => 'content', 'label' => 'Terms & Conditions Content', 'type' => 'ckeditor', 'required' => true, 'span' => 3],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Terms title'],
            ],
        ],
        'sales_statuses' => [
            'key'             => 'sales_statuses',
            'title'           => 'Sales Status Master',
            'singular'        => 'Sales Status',
            'hide_in_sidebar' => true,
            'table'        => 'master_sales_statuses',
            'folder'       => 'sales_statuses',
            'icon'         => 'fa-chart-line',
            'color'        => '#C2410C',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'module_type', 'label' => 'Module'],
                ['key' => 'name', 'label' => 'Status Name'],
                ['key' => 'color', 'label' => 'Color'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'module_type', 'label' => 'Module', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options' => [
                        'quotation'   => 'Quotation',
                        'sales_order' => 'Sales Order',
                        'dispatch'    => 'Dispatch',
                    ]],
                ['name' => 'name', 'label' => 'Status Name', 'type' => 'text', 'required' => true, 'span' => 1],
                ['name' => 'color', 'label' => 'Color', 'type' => 'color', 'required' => false, 'span' => 1, 'help' => 'Badge color'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'module_type', 'label' => 'Module', 'type' => 'select',
                    'options' => [
                        'quotation'   => 'Quotation',
                        'sales_order' => 'Sales Order',
                        'dispatch'    => 'Dispatch',
                    ]],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Status name'],
            ],
        ],
        'warehouses' => [
            'key'          => 'warehouses',
            'title'        => 'Warehouse Master',
            'singular'     => 'Warehouse',
            'table'        => 'master_warehouses',
            'folder'       => 'warehouses',
            'icon'         => 'fa-warehouse',
            'color'        => '#0F766E',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Warehouse Name'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Warehouse Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Warehouse name / code'],
            ],
        ],
        'transport_by' => [
            'key'          => 'transport_by',
            'title'        => 'Transport By Master',
            'singular'     => 'Transport By',
            'table'        => 'master_transport_by',
            'folder'       => 'transport_by',
            'icon'         => 'fa-truck',
            'color'        => '#0369A1',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Transport By'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Transport By', 'type' => 'text', 'required' => true, 'span' => 2, 'help' => 'e.g. By Road, Courier, Self'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Transport by'],
            ],
        ],
        'transporter_details' => [
            'key'          => 'transporter_details',
            'title'        => 'Transporter Detail Master',
            'singular'     => 'Transporter Detail',
            'table'        => 'master_transporter_details',
            'folder'       => 'transporter_details',
            'icon'         => 'fa-truck-fast',
            'color'        => '#0E7490',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Transporter'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Transporter Name / Detail', 'type' => 'text', 'required' => true, 'span' => 2, 'help' => 'Shown in Quotation transporter detail'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Transporter name'],
            ],
        ],
        'product_categories' => [
            'key'          => 'product_categories',
            'title'        => 'Product Category',
            'singular'     => 'Product Category',
            'module_group' => 'products',
            'table'        => 'master_product_categories',
            'folder'       => 'product_categories',
            'icon'         => 'fa-layer-group',
            'color'        => '#7C3AED',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Category Name'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Category Name', 'type' => 'text', 'required' => true, 'span' => 2],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Category name'],
            ],
        ],
        'product_subcategories' => [
            'key'          => 'product_subcategories',
            'title'        => 'Product Subcategory',
            'singular'     => 'Product Subcategory',
            'module_group' => 'products',
            'table'        => 'master_product_subcategories',
            'folder'       => 'product_subcategories',
            'icon'         => 'fa-folder-tree',
            'color'        => '#DB2777',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'product_category_id', 'label' => 'Category', 'fk_table' => 'product_categories'],
                ['key' => 'name', 'label' => 'Subcategory Name'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'product_category_id', 'label' => 'Product Category', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'product_categories', 'bind' => 'int'],
                ['name' => 'name', 'label' => 'Subcategory Name', 'type' => 'text', 'required' => true, 'span' => 1],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'product_category_id', 'label' => 'Category', 'type' => 'select', 'options_from' => 'product_categories'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Subcategory name'],
            ],
        ],
        'product_tax' => [
            'key'          => 'product_tax',
            'title'        => 'Product Tax',
            'singular'     => 'Product Tax',
            'module_group' => 'products',
            'table'        => 'master_product_tax',
            'folder'       => 'product_tax',
            'icon'         => 'fa-percent',
            'color'        => '#D97706',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Tax Name'],
                ['key' => 'rate', 'label' => 'Rate (%)'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Tax Name', 'type' => 'text', 'required' => true, 'span' => 1, 'help' => 'e.g. GST 5%, GST 12%, GST 18%'],
                ['name' => 'rate', 'label' => 'Rate (%)', 'type' => 'number', 'required' => true, 'span' => 1, 'step' => '0.01', 'bind' => 'float'],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Tax name'],
            ],
        ],
        'units' => [
            'key'          => 'units',
            'title'        => 'Unit',
            'singular'     => 'Unit',
            'module_group' => 'products',
            'table'        => 'master_units',
            'folder'       => 'units',
            'icon'         => 'fa-ruler-combined',
            'color'        => '#0891B2',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Unit Name'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Unit Name', 'type' => 'text', 'required' => true, 'span' => 1, 'help' => 'e.g. Nos, Pcs, Kg, Ltr, Set'],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Unit name / code'],
            ],
        ],
        'products' => [
            'key'          => 'products',
            'title'        => 'Product',
            'singular'     => 'Product',
            'module_group' => 'products',
            'table'        => 'master_products',
            'folder'       => 'products',
            'icon'         => 'fa-cube',
            'color'        => '#2563EB',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'name', 'label' => 'Product Name'],
                ['key' => '_variants', 'label' => 'Variants', 'virtual' => true],
                ['key' => 'product_category_id', 'label' => 'Category', 'fk_table' => 'product_categories'],
                ['key' => 'product_subcategory_id', 'label' => 'Subcategory', 'fk_table' => 'product_subcategories'],
            ],
            'fields' => [
                ['name' => 'product_category_id', 'label' => 'Category', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'product_categories', 'bind' => 'int'],
                ['name' => 'product_subcategory_id', 'label' => 'Subcategory', 'type' => 'select', 'required' => false, 'span' => 1,
                    'options_from' => 'product_subcategories', 'bind' => 'int',
                    'parent' => 'product_category_id', 'parent_key' => 'product_category_id'],
                ['name' => 'name', 'label' => 'Product Name', 'type' => 'text', 'required' => true, 'span' => 1],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1],
                ['name' => 'hsn', 'label' => 'HSN Code', 'type' => 'text', 'required' => false, 'span' => 1],
                ['name' => 'unit_id', 'label' => 'Unit', 'type' => 'select', 'required' => false, 'span' => 1,
                    'options_from' => 'units', 'bind' => 'int'],
                ['name' => 'unit', 'label' => 'Unit', 'type' => 'hidden', 'default' => ''],
                ['name' => 'price', 'label' => 'Price (₹)', 'type' => 'number', 'required' => false, 'span' => 1, 'step' => '0.01', 'bind' => 'float'],
                ['name' => 'product_tax_id', 'label' => 'Product Tax', 'type' => 'select', 'required' => false, 'span' => 1,
                    'options_from' => 'product_tax', 'bind' => 'int'],
                ['name' => 'gst_rate', 'label' => 'GST Rate (%)', 'type' => 'hidden', 'bind' => 'float', 'default' => '0'],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => false, 'span' => 3],
            ],
            'filters' => [
                ['name' => 'product_category_id', 'label' => 'Category', 'type' => 'select', 'options_from' => 'product_categories'],
                ['name' => 'product_subcategory_id', 'label' => 'Subcategory', 'type' => 'select', 'options_from' => 'product_subcategories',
                    'parent' => 'product_category_id', 'parent_key' => 'product_category_id'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Product name, code or HSN'],
            ],
        ],
        'product_variants' => [
            'key'             => 'product_variants',
            'title'           => 'Product Variant',
            'singular'        => 'Product Variant',
            'module_group'    => 'products',
            'hide_in_sidebar' => true,
            'table'        => 'master_product_variants',
            'folder'       => 'product_variants',
            'icon'         => 'fa-cubes',
            'color'        => '#059669',
            'name_field'   => 'name',
            'list_columns' => [
                ['key' => 'product_id', 'label' => 'Product', 'fk_table' => 'products'],
                ['key' => 'name', 'label' => 'Variant Name'],
                ['key' => 'code', 'label' => 'Code'],
                ['key' => 'price', 'label' => 'Price'],
                ['key' => 'sort_order', 'label' => 'Sort'],
            ],
            'fields' => [
                ['name' => 'product_id', 'label' => 'Product', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'products', 'bind' => 'int'],
                ['name' => 'name', 'label' => 'Variant Name', 'type' => 'text', 'required' => true, 'span' => 1, 'help' => 'e.g. 500ml, Red, 10W'],
                ['name' => 'code', 'label' => 'Code', 'type' => 'text', 'required' => false, 'span' => 1],
                ['name' => 'price', 'label' => 'Price (₹)', 'type' => 'number', 'required' => false, 'span' => 1, 'step' => '0.01', 'bind' => 'float'],
                ['name' => 'sort_order', 'label' => 'Sort Order', 'type' => 'number', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'product_id', 'label' => 'Product', 'type' => 'select', 'options_from' => 'products'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Variant name or code'],
            ],
        ],
        'expense_categories' => [
            'key'             => 'expense_categories',
            'title'           => 'Expense Category',
            'singular'        => 'Expense Category',
            'hide_in_sidebar' => true,
            'table'           => 'master_expense_categories',
            'folder'          => 'expense_categories',
            'icon'            => 'fa-wallet',
            'color'           => '#0D9488',
            'name_field'      => 'name',
            'list_columns'    => [
                ['key' => 'name', 'label' => 'Category Name'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Category Name', 'type' => 'text', 'required' => true, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Category name'],
            ],
        ],
        'expense_subcategories' => [
            'key'             => 'expense_subcategories',
            'title'           => 'Expense Sub Category',
            'singular'        => 'Expense Sub Category',
            'hide_in_sidebar' => true,
            'table'           => 'master_expense_subcategories',
            'folder'          => 'expense_subcategories',
            'icon'            => 'fa-sitemap',
            'color'           => '#0EA5E9',
            'name_field'      => 'name',
            'list_columns'    => [
                ['key' => 'name', 'label' => 'Sub Category Name'],
                ['key' => 'expense_category_id', 'label' => 'Expense Category', 'fk_table' => 'expense_categories'],
                ['key' => 'expense_type', 'label' => 'Expense Type'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Expense SubCategory Name', 'type' => 'text', 'required' => true, 'span' => 1],
                ['name' => 'expense_category_id', 'label' => 'Expense Category', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => 'expense_categories', 'bind' => 'int'],
                ['name' => 'expense_type', 'label' => 'Expense Type', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options' => ['General' => 'General', 'KM' => 'KM', 'Food' => 'Food']],
                ['name' => 'team_person_id', 'label' => 'Team Person', 'type' => 'select', 'required' => true, 'span' => 1,
                    'options_from' => ['table' => 'users', 'name_field' => 'full_name', 'order_by' => 'full_name ASC'], 'bind' => 'int'],
                ['name' => 'min_amount', 'label' => 'Min Amount', 'type' => 'number', 'required' => true, 'span' => 1,
                    'step' => '0.01', 'bind' => 'float', 'show_when' => ['expense_type' => 'General']],
                ['name' => 'max_amount', 'label' => 'Max Amount', 'type' => 'number', 'required' => true, 'span' => 1,
                    'step' => '0.01', 'bind' => 'float', 'show_when' => ['expense_type' => 'General']],
                ['name' => 'per_km_rate', 'label' => 'Per KM Rate', 'type' => 'number', 'required' => true, 'span' => 1,
                    'step' => '0.01', 'bind' => 'float', 'show_when' => ['expense_type' => 'KM']],
                ['name' => 'fix_amount', 'label' => 'Fix Amount', 'type' => 'number', 'required' => true, 'span' => 1,
                    'step' => '0.01', 'bind' => 'float', 'show_when' => ['expense_type' => 'Food']],
                ['name' => 'from_time', 'label' => 'From Time', 'type' => 'time', 'required' => true, 'span' => 1,
                    'show_when' => ['expense_type' => 'Food']],
                ['name' => 'to_time', 'label' => 'To Time', 'type' => 'time', 'required' => true, 'span' => 1,
                    'show_when' => ['expense_type' => 'Food']],
                ['name' => 'is_image_required', 'label' => 'Is Image Required?', 'type' => 'checkbox', 'required' => false, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'expense_category_id', 'label' => 'Expense Category', 'type' => 'select', 'options_from' => 'expense_categories'],
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Sub category name'],
            ],
        ],
        'leave_types' => [
            'key'             => 'leave_types',
            'title'           => 'Leave Type',
            'singular'        => 'Leave Type',
            'hide_in_sidebar' => true,
            'table'           => 'master_leave_types',
            'folder'          => 'leave_types',
            'icon'            => 'fa-calendar-minus',
            'color'           => '#7C3AED',
            'name_field'      => 'name',
            'list_columns'    => [
                ['key' => 'name', 'label' => 'Leave Type'],
            ],
            'fields' => [
                ['name' => 'name', 'label' => 'Leave Type Name', 'type' => 'text', 'required' => true, 'span' => 1],
            ],
            'filters' => [
                ['name' => 'q', 'label' => 'Search', 'type' => 'text', 'placeholder' => 'Leave type'],
            ],
        ],
    ];
}

function getMasterConfig($key)
{
    $all = getMastersConfig();
    return $all[$key] ?? null;
}

/**
 * Product catalog master keys (separate from general Masters).
 * @return list<string>
 */
function getProductMasterKeys()
{
    return [
        'product_categories',
        'product_subcategories',
        'product_tax',
        'products',
        'product_variants',
    ];
}

function isProductMaster($key)
{
    return in_array((string) $key, getProductMasterKeys(), true);
}

/**
 * @param string $group products|general|all
 * @return array<string,array>
 */
function getMastersConfigByGroup($group = 'all')
{
    $all = getMastersConfig();
    $group = strtolower((string) $group);
    if ($group === 'all') {
        return $all;
    }
    $out = [];
    foreach ($all as $key => $m) {
        $mg = (string) ($m['module_group'] ?? 'general');
        if ($group === 'products' && $mg === 'products') {
            $out[$key] = $m;
        } elseif ($group === 'general' && $mg !== 'products') {
            $out[$key] = $m;
        }
    }
    return $out;
}
