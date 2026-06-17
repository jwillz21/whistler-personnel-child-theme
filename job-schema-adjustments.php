<?php

/* ---------------------------------------------------------------------------------------------
   ADD WPJM FIELDS
--------------------------------------------------------------------------------------------- */
add_filter( 'job_manager_job_listing_data_fields', function( $fields ) {

    $fields['_job_salary_min'] = [
        'label'       => 'Salary Min',
        'type'        => 'text',
        'placeholder' => 'e.g. 70000',
        'priority'    => 13,
    ];

    $fields['_job_salary_max'] = [
        'label'       => 'Salary Max',
        'type'        => 'text',
        'placeholder' => 'e.g. 100000',
        'priority'    => 14,
    ];

    $fields['_job_postal_code'] = [
        'label'       => 'Company Postal Code',
        'type'        => 'text',
        'placeholder' => 'e.g. V0N 1B0',
        'priority'    => 6,
    ];

    $fields['_job_street_address'] = [
        'label'       => 'Company Street Address',
        'type'        => 'text',
        'placeholder' => 'e.g. 123 Main St',
        'priority'    => 5,
    ];

    return $fields;
});


/* ---------------------------------------------------------------------------------------------
   FIX GOOGLE JOBS SCHEMA
   --------------------------------------------------------------------------------------------- */
add_filter( 'wpjm_get_job_listing_structured_data', function( $data, $post ) {

    // Context data
    $data['@context'] = 'https://schema.org';

    /* -----------------------------------------
     * DESCRIPTION (CRITICAL FIX) - Google requires a clean, text-only description without HTML tags or special characters. This adjustment ensures that the job description is properly formatted for Google's requirements, improving the chances of the job listing being displayed correctly in search results and avoiding potential issues with schema validation.
     * ----------------------------------------- */

    $raw = $post->post_content;

    // DO NOT double-encode or re-escape later
    $description = apply_filters( 'the_content', $raw );

    // Remove known junk
    $description = preg_replace('/<div class="gmail_quote">.*?<\/div>/si', '', $description);
    $description = preg_replace('/data-saferedirecturl="[^"]*"/i', '', $description);
    $description = preg_replace('/<li>\s*<\/li>/i', '', $description);

    // IMPORTANT: decode ONLY ONCE
    $description = html_entity_decode($description, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // Allow safe HTML ONLY (DO NOT re-encode later)
    $data['description'] = wp_kses_post($description);


    // Set Direct apply to false to prevent Google from showing the "Apply Now" button, which can lead to a better user experience and more direct traffic to the site.
    $data['directApply'] = false;

    /* -----------------------------------------
     * LOCATION SCHEMA
     * ----------------------------------------- */
    $postal_code = get_post_meta( $post->ID, '_job_postal_code', true );
    $street_address = get_post_meta( $post->ID, '_job_street_address', true );
    $locality = get_post_meta( $post->ID, '_job_location', true );
    $url = get_site_url();
    $site_default_location = ($url === "https://www.whistler-jobs.com") ? "Whistler" : (($url === "https://www.squamish-jobs.com") ? "Squamish": null);
    $data['jobLocation'] = [
        '@type' => 'Place',
        'address' => array_filter([
            '@type'           => 'PostalAddress',
            'addressLocality' => $locality ?: $site_default_location ?: null,
            'addressRegion'   => 'BC',
            'addressCountry'  => 'CA',
            'postalCode'      => $postal_code ?: null,
            'streetAddress'   => $street_address ?: null,
        ]),
    ];

    /* -----------------------------------------
     * SALARY (MIN/MAX) and unit adjustments
     * ----------------------------------------- */
    $min = get_post_meta( $post->ID, '_job_salary_min', true );
    $max = get_post_meta( $post->ID, '_job_salary_max', true );
    $salary_unit = get_post_meta( $post->ID, '_job_salary_unit', true );
	
    $min = ($min !== '') ? (float) $min : null;
    $max = ($max !== '') ? (float) $max : null;

    if ( $min !== null && $max !== null && $min == $max ) {

        // SAME VALUE → single salary
        $data['baseSalary'] = [
            '@type'    => 'MonetaryAmount',
            'currency' => 'CAD',
            'value'    => [
                '@type'    => 'QuantitativeValue',
                'value'    => $min,
                'unitText' => $salary_unit,
            ],
        ];

    } elseif ( $min !== null && $max !== null ) {

        // RANGE → min/max
        $data['baseSalary'] = [
            '@type'    => 'MonetaryAmount',
            'currency' => 'CAD',
            'value'    => [
                '@type'    => 'QuantitativeValue',
                'minValue' => $min,
                'maxValue' => $max,
                'unitText' => $salary_unit,
            ],
        ];
    } elseif ( ($min !== null) && ($max === null) ) {

        // ONLY MIN - use min as value if max is not provided
        $data['baseSalary'] = [
            '@type'    => 'MonetaryAmount',
            'currency' => 'CAD',
            'value'    => [
                '@type'    => 'QuantitativeValue',
                'value'    => $min,
                'unitText' => $salary_unit,
            ],
        ];
    } elseif ( ($max !== null) && ($min === null) ) {

        // ONLY MAX - use max as value if min is not provided
        $data['baseSalary'] = [
            '@type'    => 'MonetaryAmount',
            'currency' => 'CAD',
            'value'    => [
                '@type'    => 'QuantitativeValue',
                'value'    => $max,
                'unitText' => $salary_unit,
            ],
        ];
    }

    return $data;

}, 9999, 2 );