<?php

defined('ABSPATH') || exit;

use Fau\DegreeProgram\Display\API;
//use Fau\DegreeProgram\Display\Filters;
use Fau\DegreeProgram\Display\Utils;

use function Fau\DegreeProgram\Display\Config\get_constants;
use function \Fau\DegreeProgram\Display\Config\get_labels;
use function \Fau\DegreeProgram\Display\Config\get_meinstudium_options;

if (empty($atts[ 'degreeProgram' ])) {
    print '<div class="components-placeholder is-large">' . __(
            'Please select a degree program.',
            'fau-studium-display'
        ) . '</div>';

    return;
}
if (empty($data)) {
    print '<div class="components-placeholder is-large">' . __('No data available.', 'fau-studium-display') . '</div>';
    return;
}

//print "<pre>"; var_dump($data); print "</pre>";

$theme_family        = Utils::getThemeFamily() != 'fau-elemental' ? '-default' : '';
$theme_family        = Utils::getThemeFamily();
$items               = $atts[ 'selectedItemsFull' ] ?? [];
$lang                = $atts[ 'language' ] ?? 'de';
$labels              = get_labels($lang);
$descriptions        = get_labels($lang, 'description');
$constants           = get_constants($lang);
$meinstudium_options = get_meinstudium_options($lang);
$strings             = $data['settings'];

$number_of_students_raw = $data[ 'number_of_students' ][0][ 'name' ] ?? '';
if ( ! empty($number_of_students_raw)) {
    if (str_contains($number_of_students_raw, '-')) {
        $number_of_students_array = explode('-', $number_of_students_raw);
        $number_of_students       = $number_of_students_array[ 1 ];
    } else {
        $number_of_students = filter_var($number_of_students_raw, FILTER_SANITIZE_NUMBER_INT);
    }
}
$standard_duration = $data[ 'standard_duration' ] ?? '';
$standard_duration_years = '';
$standard_duration_months = '';
$standard_duration_iso    = '';
if ( ! empty($standard_duration)) {
    $standard_duration_years  = floor((int)$standard_duration / 2);
    $standard_duration_months = (int)$standard_duration % 2;
    $standard_duration_iso    = 'P' . $standard_duration_years . 'Y' . ($standard_duration_months > 0 ? $standard_duration_months . 'M' : '');
}
$quicklinks    = [];
$image_credits = [];

/*
 * Build items
 */

// Thumbnail
if (in_array('teaser_image', $items)) {
    global $post_id;
    $thumbnail       = $data[ '_thumbnail_rendered' ] ?? '';
    $attachment_id   = get_post_thumbnail_id($post_id);
    $attachment_meta = wp_get_attachment_metadata($attachment_id);
    $attachment_url  = wp_get_attachment_url($attachment_id);
    if ( ! empty($attachment_meta[ 'image_meta' ][ 'credit' ])) {
        $image_credits[ $attachment_url ] = $attachment_meta[ 'image_meta' ][ 'credit' ];
        //Filters::pushCopyright($attachment_meta['image_meta']['credit'], $attachment_id);
    } elseif ( ! empty($attachment_meta[ 'image_meta' ][ 'copyright' ])) {
        $image_credits[ $attachment_url ] = $attachment_meta[ 'image_meta' ][ 'copyright' ];
        //Filters::pushCopyright($attachment_meta['image_meta']['copyright'], $attachment_id);
    }
} else {
    $thumbnail = '';
}

// Title
$degrees = $data['degree'];
$degree_names = [];
$degree_abbreviations = [];
foreach ($degrees as $degree) {
    $degree_names[] = $degree['name'];
    $degree_abbreviations[] = $degree['abbreviation'];
}
if (in_array('title', $items) && ! empty($data[ 'title' ])) {
    $title = '<span itemprop="name">' . $data[ 'title' ] . '</span>' . (! empty($degree_abbreviations) ? ' (' . implode('/', $degree_abbreviations) . ')' : '');
    $title = '<h1 class="title">' . $title . '</h1>';
} else {
    $title = '<meta name="title" itemprop="name" content="' . esc_attr($data[ 'title' ]) . '">';
}

// Subtitle
if (in_array('subtitle', $items) && ! empty($data[ 'subtitle' ])) {
    $subtitle = '<p class="program-subtitle">' . $data[ 'subtitle' ] . '</p>';
} else {
    $subtitle = '';
}

// Meta data
$meta_data = $constants[ 'schema_termsPerYear' ]
             . $constants[ 'schema_termDuration' ]
             . $constants[ 'schema_provider' ]
             . $constants[ 'schema_offer' ];
if ( ! empty($data[ 'url' ])) {
    $meta_data .= '<meta itemprop="url" content="' . esc_url($data[ 'url' ]) . '">';
}
if ( ! empty($data[ 'structure' ])) {
    $meta_data .= '<div itemprop="hasCourseInstance" itemscope itemtype="https://schema.org/CourseInstance">'
                  . '<meta itemprop="name" content="' . $labels[ 'structure' ] . '">'
                  . '<meta itemprop="courseMode" content="Onsite">'
                  . '<meta itemprop="courseWorkload" content="' . ($standard_duration_iso ?? 'P2Y') . '">'
                  . '<meta itemprop="description" content="' . strip_tags(
                      $data[ 'structure' ]
                  ) . '">'
                  . '</div>';
}

// Entry Text
if (in_array('entry_text', $items) && ! empty($data[ 'entry_text' ])) {
    $entry_text = '<div class="entry-text width-small">' . str_replace(
            '<p>',
            '<p class="is-style-intro-text">',
            $data[ 'entry_text' ]
        ) . '</div>';
} else {
    $entry_text = '';
}

// Fact Sheet
if (in_array('fact_sheet', $items)) {
    $facts = [
        'degree'                 => [
            'label'    => $labels[ 'degree' ] ?? 'degree',
            'value'    => implode(', ', $degree_names),
            'itemprop' => 'educationalCredentialAwarded'
        ],
        'admission_requirements_bachelor_teaching' => [
            'label'    => $labels[ 'admission_requirements_bachelor_teaching' ] ?? 'admission_requirements_bachelor_teaching',
            'value'    => $data[ 'adm_req_bachelor_teaching' ][ 0 ][ 'name' ] ?? '',
            'itemprop' => 'programPrerequisites'
        ],
        'admission_requirements_bachelor_teaching_higher' => [
            'label'    => $labels[ 'admission_requirements_bachelor_teaching_higher' ] ?? 'admission_requirements_bachelor_teaching_higher',
            'value'    => $data[ 'adm_req_bachelor_teaching_higher' ][ 0 ][ 'name' ] ?? '',
            'itemprop' => 'programPrerequisites'
        ],
        'admission_requirements_master' => [
            'label'    => $labels[ 'admission_requirements_master' ] ?? 'admission_requirements_master',
            'value'    => $data[ 'adm_req_master' ][ 0 ][ 'name' ] ?? '',
            'itemprop' => 'programPrerequisites'
        ],
        'standard_duration'      => [
            'label'            => $labels[ 'standard_duration' ] ?? 'standard_duration',
            'value'            => (! empty($data[ 'standard_duration' ]) ? sprintf(
                $labels[ '%s_semesters' ],
                $data[ 'standard_duration' ]
            ) : ''),
            'itemprop'         => 'timeToComplete',
            'itemprop_content' => (! empty($data[ 'standard_duration' ]) ? $standard_duration_iso : ''),
        ],
        'teaching_language'      => [
            'label' => $labels[ 'teaching_language' ] ?? 'teaching_language',
            'value' => $data[ 'teaching_language' ][0]['name'] ?? ''
        ],
        'faculty'                => [
            'label' => $labels[ 'faculty' ] ?? 'faculty',
            'value' => ! empty($data[ 'faculty' ]) ? implode(
                ', ',
                array_column(
                    $data[ 'faculty' ],
                    'name'
                )
            ) : ''
        ],
        'start'                  => [
            'label' => $labels[ 'start_of_studies' ] ?? 'start_of_studies',
            'value' => !empty($data[ 'start_of_studies' ]) ? implode(', ', array_column(
                $data[ 'start_of_studies' ],
                'name'
            )) : '',
            //'itemprop' => 'startDate'
        ],
        'number_of_students'     => [
            'label'            => $labels[ 'number_of_students' ] ?? 'number_of_students',
            'value'            => $data[ 'number_of_students' ][0][ 'name' ] ?? '',
            'itemprop'         => 'maximumEnrollment',
            'itemprop_content' => $number_of_students ?? ''
        ],
        'location'               => [
            'label' => $labels[ 'location' ] ?? 'location',
            'value' => !empty($data[ 'study_location' ]) ? implode(', ', array_column(
                $data[ 'study_location' ],
                'name'
            )) : '',
        ],
        'attributes'             => [
            'label' => $labels[ 'attributes' ] ?? 'attributes',
            'value' => !empty($data[ 'attribute' ]) ? implode(', ', array_column(
                $data[ 'attribute' ],
                'name'
            )) : '',
        ]
    ];

    $fact_list = '';
    foreach ($facts as $fact) {
        if ( ! empty($fact[ 'value' ])) {
            $fact_list .= '<div class="dpair"><dt>' . $fact[ 'label' ] . '</dt>'
                          . '<dd' . (isset($fact[ 'itemprop' ]) ? ' itemprop="' . $fact[ 'itemprop' ] . '"' : '') . (isset($fact[ 'itemprop_content' ]) ? ' content="' . $fact[ 'itemprop_content' ] . '"' : '') . '>' . $fact[ 'value' ] . '</dd></div>';
        }
    }

    $news = [];
    if ( ! empty($data[ 'news' ])) {
        $today = wp_date('Y-m-d');
        if ( ! empty($data[ 'news_expiry_date' ]) && $data[ 'news_expiry_date' ] >= $today) {
            $news = [
                'label' => $labels[ 'news' ] ?? 'news',
                'value' => $data[ 'news' ],
            ];
        }
    }

    $fact_sheet = '<div class="fact-sheet width-small">
            <div class="icon-thumbtack"></div>
            <h2>' . ($labels[ 'fact_sheet' ] ?? 'fact_sheet') . '</h2>';
    if ( ! empty($fact_list)) {
        $fact_sheet .= '<dl class="facts">' . $fact_list . '</dl>';
    }
    if ( ! empty($news)) {
        $fact_sheet .= '<dl class="special-features">'
                       . '<dt>' . $news[ 'label' ] . '</dt>'
                       . '<dd>' . $news[ 'value' ] . '</dd>'
                       . '</dl>';
    }
    $fact_sheet .= '</div>';
} else {
    $fact_sheet = '';
}

// Content Collapsibles
if (in_array('about', $items)
    || in_array('structure', $items)
    || in_array('specializations', $items)
    || in_array('qualities_and_skills', $items)
    || in_array('career_prospects', $items)
    || in_array('links.downloads', $items)
    || in_array('special_features', $items)
    || in_array('combinations', $items)) {
    $content_fields_all = [
        'structure',
        'specializations',
        'qualities_and_skills',
        'career_prospects',
        'links.downloads',
        'special_features',
        'combinations'
    ];
    $content_fields     = array_intersect($content_fields_all, $items);

    if (in_array('structure', $items)
        && ! empty($data[ 'structure' ])
        && ! empty($data[ 'url' ])) {

        $data[ 'structure' ] .= '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a href="' . $data[ 'url' ] . '" class="wp-block-button__link wp-element-button">' . ($labels[ 'url' ] ?? 'url') . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
    }

    $content_title = ($labels[ 'program_overview' ] ?? 'program_overview');
    $content_id    = sanitize_title($content_title);
    $content       = '<div class="width-large"><div class="wp-block-fau-elemental-fau-meta-headline" id="' . $content_id . '">' . $content_title . '</div>'
                     . '<div class="program-details width-small">';

    if (in_array('about', $items)) {
        $content .= '<h2>' . ($labels[ 'about' ] ?? 'about') . '</h2><div itemprop="description">' . do_shortcode(
                $data[ 'about' ]
            ) . '</div>';
    }

    $content_html = '<!-- wp:rrze-elements/collapsibles {"hstart":3,"expandLabel":"Alle ausklappen"} -->';
    foreach ($content_fields as $field) {
        $field_name = str_replace('content.', '', $field);
        if ( ! empty($data[ $field_name ]) && !is_array($data[ $field_name ])) {
            $content_html .= '<!-- wp:rrze-elements/collapse {"hstart":3,"title":"' . ($labels[ $field_name ] ?? $field_name) . '","jumpName":"' . sanitize_title(
                    $labels[ $field_name ] ?? $field_name
                ) . '","isCustomJumpname":true} --><!-- wp:paragraph -->
        ' . $data[ $field_name ]
                             . '<!-- /wp:paragraph --><!-- /wp:rrze-elements/collapse -->';
        }
        if ($field == 'combinations' && ( ! empty($data[ 'combinations' ]) || ! empty($data[ 'limited_combinations' ]))) {
            $content_html .= '<!-- wp:rrze-elements/collapse {"hstart":3,"title":"' . ($labels[ $field_name ] ?? $field_name) . '","jumpName":"' . sanitize_title(
                    $labels[ $field_name ] ?? $field_name
                ) . '","isCustomJumpname":true} --><!-- wp:paragraph -->';
            if ( ! empty($data[ 'combinations' ])) {
                $content_html .= '<h4>' . ($labels[ 'possible_combinations' ] ?? 'possible_combinations') . '</h4><ul class="program-combinations wp-block-list">';
                foreach ($data[ 'combinations' ] as $combination) {
                    $content_html .= sprintf(
                        '<li><a href="%s">%s</a></li>',
                        $combination[ 'url' ],
                        $combination[ 'title' ]
                    );
                }
                $content_html .= '</ul>';
                $content_html .= ! empty($descriptions[ 'possible_combinations' ]) ? '<p>' . $descriptions[ 'possible_combinations' ] . '</p>' : '';
            }
            if ( ! empty($data[ 'limited_combinations' ])) {
                $content_html .= '<h4>' . ($labels[ 'limited_combinations' ] ?? 'limited_combinations') . '</h4><ul class="program-limited-combinations wp-block-list">';
                foreach ($data[ 'limited_combinations' ] as $limited_combination) {
                    $content_html .= sprintf(
                        '<li><a href="%s">%s</a></li>',
                        $limited_combination[ 'url' ],
                        $limited_combination[ 'title' ]
                    );
                }
                $content_html .= '</ul>';
                $content_html .= ! empty($descriptions[ 'limited_combinations' ]) ? '<p>' . $descriptions[ 'limited_combinations' ] . '</p>' : '';
            }
            $content_html .= '<!-- /wp:paragraph --><!-- /wp:rrze-elements/collapse -->';
        }
        if ($field == 'links.downloads') {
            $fields_downloads = [
                'module_handbook',
                'examination_regulations'
            ];
            $links_downloads  = [];
            foreach ($fields_downloads as $item) {
                if ( ! empty($data[ $item ])) {
                    $links_downloads[ $item ] = '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a href="' . $data[ $item ] . '" class="wp-block-button__link wp-element-button">' . ($labels[ $item ] ?? $item) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
                }
            }
            if (empty($links_downloads)) {
                continue;
            }
            $link_buttons = implode('', $links_downloads);

            $content_html .= '<!-- wp:rrze-elements/collapse {"hstart":3,"title":"' . ($strings['links'][ 'handbook_regulations' ]['label'] ?? 'Module handbook and examination regulations') . '","jumpName":"' . sanitize_title(
                    ($strings['links'][ 'handbook_regulations' ]['label'] ?? 'Module handbook and examination regulations')
                ) . '","isCustomJumpname":true} --><!-- wp:paragraph -->';

            $content_html .= $strings['links'][ 'handbook_regulations' ]['text'] ?? '';

            $content_html .= do_blocks($link_buttons);

            $content_html .= '<!-- /wp:paragraph --><!-- /wp:rrze-elements/collapse -->';
        }
    }
    $content_html .= '<!-- /wp:rrze-elements/collapsibles -->';
    $content_html = str_replace('sizes="auto,', 'sizes="', $content_html);
    $content      .= do_blocks($content_html);
    $content      .= '</div></div>';

    /*$quicklinks[0] = '<!-- wp:button -->
                <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#' . $content_id . '">' . $content_title . '</a></div>
                <!-- /wp:button -->';*/
    $quicklinks[ 0 ] = '{"id":"","title":"' . $content_title . '","description":"","url":"#' . $content_id . '","facultyColor":"default"}';
} else {
    $content = '';
}

// Videos
if (in_array('videos', $items) && ! empty($data[ 'videos' ])) {
    $videos_html = '<div class="program-videos"><!-- wp:columns --><div class="wp-block-columns alignwide">';
    foreach ($data[ 'videos' ] as $video) {
        $videos_html .= '<!-- wp:column --><div class="wp-block-column">'
                        . '<!-- wp:rrze/rrze-video {"url":"' . $video . '"} /-->'
                        . '</div><!-- /wp:column -->';
    }
    $videos_html .= '</div><!-- /wp:columns --></div>';
    $videos      = do_blocks($videos_html);
} else {
    $videos = '';
}

// Admission Requirements and Application
if (in_array('admission_requirements_application', $items)) {
    $admission_requirements      = [];
    $application_process_buttons = [];
    $admission_more = [];
    if ( ! empty($data[ 'adm_req_bachelor_teaching' ][0])) {
        $bt_url = $data[ 'adm_req_bachelor_teaching' ][0][ 'link_url' ] ?? '';
        $bt_link_text = !empty($data[ 'adm_req_bachelor_teaching' ][0][ 'link_text' ]) ? $data[ 'adm_req_bachelor_teaching' ][0][ 'link_text' ] : $data[ 'adm_req_bachelor_teaching' ][0][ 'name' ];
        if (!empty($bt_url)) {
            $bt_link_text = '<a href="' . $bt_url . '">' . $bt_link_text . '</a>';
        }
        $admission_requirements[ 'bachelor_teaching' ] = $labels[ '1st_semester' ] . ': ' . $bt_link_text;
        $admission_more['bachelor_teaching'] =  '<a href="' . $bt_url . '">' . __('Application for the first semester – German applicants', 'fau-studium-display') . '</a><br />' . __('Information on standard application and enrolment deadlines', 'fau-studium-display');
        $application_process_buttons[] = [
            'text' => $labels[ 'how_to_apply_1st_semester' ],
            'url'  => $bt_url,
        ];
    }
    if ( ! empty($data[ 'adm_req_bachelor_teaching_higher' ] [0])) {
        $bth_url = $data['adm_req_bachelor_teaching'][0]['link_url'] ??'';
        $bth_link_text = !empty($data[ 'adm_req_bachelor_teaching_higher' ][0][ 'link_text' ]) ? $data[ 'adm_req_bachelor_teaching_higher' ][0][ 'link_text' ] : $data[ 'adm_req_bachelor_teaching_higher' ][0][ 'name' ];
        if (!empty($bth_url)) {
            $bth_link_text = '<a href="' . $bth_url . '">' . $bth_link_text . '</a>';
        }
        $admission_requirements[ 'teaching_degree_higher_semester' ] = $labels[ 'higher_semesters' ] . ': ' . $bth_link_text;
        $admission_more['bachelor_teaching_higher'] =  '<a href="' . $bth_url . '">' . __('Application for a higher semester – German applicants', 'fau-studium-display') . '</a><br />' . __('Information on admission requirements and the application process for entry into a higher semester', 'fau-studium-display');
        $application_process_buttons[] = [
            'text' => $labels[ 'how_to_apply_higher_semester' ],
            'url'  => $bth_url,
        ];
    }
    if ( ! empty($data[ 'adm_req_master' ])) {
        $m_url = $data[ 'adm_req_master' ][0][ 'link_url' ] ?? '';
        $m_link_text = !empty($data[ 'adm_req_master' ][0][ 'link_text' ]) ? $data[ 'adm_req_master' ][0][ 'link_text' ] : $data[ 'adm_req_master' ][0][ 'name' ];
        if (!empty($m_url)) {
            $m_link_text = '<a href="' . $m_url . '">' . $m_link_text . '</a>';
        }
        $admission_requirements[ 'master' ] = 'Master: ' . $m_link_text;
        $admission_more['master'] =  '<a href="' . $m_url . '">' . __('Application for the Master’s degree program – German applicants', 'fau-studium-display') . '</a><br />' . __('Information on standard application and enrolment deadlines', 'fau-studium-display');
        $application_process_buttons[]      = [
            'text' => $labels[ 'how_to_apply' ],
            'url'  => $m_url,
        ];
    }
    if ( ! empty($strings['links'][ 'notes_for_international_applicants' ][ 'link_url' ])) {
        $admission_more['internationals'] = '<a href="' . $strings['links'][ 'notes_for_international_applicants' ][ 'link_url' ] . '">' . $strings['links'][ 'notes_for_international_applicants' ][ 'link_text' ] . '</a><br />' . __('Information on applications, proof of language proficiency, deadlines, fees and other requirements', 'fau-studium-display');
    }

    if (empty($data[ 'application_periods' ])) {
        $deadlines = [];
    } else {
        $deadlines['germany'][ 'winter_semester' ] = $labels[ 'winter_semester' ] . ': ' . (empty($data[ 'application_periods' ]['winter']['germany']) ? $labels[ 'not_possible' ] : strip_tags(
                $data[ 'application_periods' ]['winter']['germany']
            ));
        $deadlines['germany']['summer_semester'] = $labels[ 'summer_semester' ] . ': ' . (empty($data[ 'application_periods' ]['summer']['germany']) ? $labels[ 'not_possible' ] : strip_tags(
                $data[ 'application_periods' ]['summer']['germany']
            ));
        $deadlines['international'][ 'winter_semester' ] = $labels[ 'winter_semester' ] . ': ' . (empty($data[ 'application_periods' ]['winter']['international']) ? $labels[ 'not_possible' ] : strip_tags(
                $data[ 'application_periods' ]['winter']['international']
            ));
        $deadlines['international']['summer_semester'] = $labels[ 'summer_semester' ] . ': ' . (empty($data[ 'application_periods' ]['summer']['international']) ? $labels[ 'not_possible' ] : strip_tags(
                $data[ 'application_periods' ]['summer']['international']
            ));
    }

    $language_skills = [];
    if ( ! empty($data[ 'language_skills' ])) {
        $language_skills[] = strip_tags($data[ 'language_skills' ]);
    }
    if ( ! empty($data[ 'german_for_int_students' ][0][ 'link_text' ])
         && ! empty($data[ 'german_for_int_students' ][0][ 'link_url' ])) {
        $language_skills[] = ($labels[ 'german_for_int_students' ] ?? 'german_language_skills_for_international_students') . ': <a href="' . $data[ 'german_for_int_students' ][0][ 'link_url' ] . '">' . $data[ 'german_for_int_students' ][0][ 'link_text' ] . '</a>';
    } elseif ( ! empty($data[ 'german_for_int_students' ][0][ 'name' ])) {
        $language_skills[] = ($labels[ 'german_for_int_students' ] ?? 'german_language_skills_for_international_students') . ': ' . $data[ 'german_for_int_students' ][0][ 'name' ];
    }

    $content_related_master_requirements = (/*in_array('content_related_master_requirements', $items) && */ ! empty($data[ 'content_related_master_requirements' ])) ? '<div itemprop="programPrerequisites">' . str_replace(
            '<ul>',
            '<ul class="wp-block-list">',
            $data[ 'content_related_master_requirements' ]
        ) . '</div>' : '';

    $admission_details = [];
    if (!empty($strings['links']['entrance_qualification']['text'])) {
        $admission_details[] = '<h4>' . ($strings['links']['entrance_qualification']['label'] ?? '') . '</h4>'
            .$strings['links']['entrance_qualification']['text'];
    }

    if (!empty($strings['links']['fees_for_internationals']['text'])) {
        $admission_details[] = '<h4>' . ($strings['links']['fees_for_internationals']['label'] ?? '') . '</h4>'
            .$strings['links']['fees_for_internationals']['text'];
    }

    if (!empty($data['adm_req_bachelor_teaching'][0]['name'])
        && (str_contains($data['adm_req_bachelor_teaching'][0]['name'], 'Eignungsprüfung') || str_contains($data['adm_req_bachelor_teaching'][0]['name'], 'Aptitude test'))) {
        $admission_details[] = '<h4>' . __('Aptitude assessment procedure (EFV)', 'fau-studium-display') . '</h4>'
            . '<p>' . ($data[ 'adm_req_bachelor_teaching' ][ 0 ][ 'description' ] ?? $data[ 'adm_req_bachelor_teaching' ][ 0 ][ 'name' ]) . '</p>';
    }
    if (!empty($data['adm_req_bachelor_teaching'][0]['name'])
        && (str_contains($data['adm_req_bachelor_teaching'][0]['name'], 'Voranmeldeverfahren') || str_contains($data['adm_req_bachelor_teaching'][0]['name'], 'Advance registration'))) {
        $admission_details[] = '<h4>' . __('Advance registration (Uni-VOR)', 'fau-studium-display') . '</h4>'
            . '<p>' . ($data['adm_req_bachelor_teaching'][0]['description'] ?? $data['adm_req_bachelor_teaching'][0]['name']) . '</p>';
    }

    if (!empty($data['details_and_notes'])) {
        $admission_details[] = '<h4>' . __('Additional information', 'fau-studium-display') . '</h4>'
            .$data['details_and_notes'];
    }

    $admission_requirements_application = '';
    if ( ! empty($admission_requirements)
         || ! empty($deadlines)
         || ! empty($language_skills)
         || ! empty($content_related_master_requirements)
         || ! empty($admission_details)
         || ! empty($admission_more)) {
        $admission_requirements_application_title = ($labels[ 'application_for_program' ] ?? 'application_for_program');
        $admission_requirements_application_id    = sanitize_title($admission_requirements_application_title);
        $admission_requirements_application       .= '<div class="program-admission width-small"><h2>' . ($labels[ 'admission_requirements_application' ] ?? 'admission_requirements_application') . '</h2>';
        /*$quicklinks[2] = '<!-- wp:button -->
            <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#' . $admission_requirements_application_id . '">' . $admission_requirements_application_title . '</a></div>
            <!-- /wp:button -->';*/
        $quicklinks[ 2 ]                    = '{"id":"","title":"' . $admission_requirements_application_title . '","description":"","url":"#' . $admission_requirements_application_id . '","facultyColor":"default"}';
        if (!empty($strings['links']['admission_intro']['text'])) {
            $admission_requirements_application .= $strings['links']['admission_intro']['text'];
        }

        if ( ! empty($admission_requirements)) {
            $admission_requirements_application .= '<h3>' . ($labels[ 'admission_requirements' ] ?? 'admission_requirements') . '</h3><ul class="wp-block-list">';
            foreach ($admission_requirements as $requirement) {
                $admission_requirements_application .= '<li>' . $requirement . '</li>';
            }
            $admission_requirements_application .= '</ul>';
        }

        if ( ! empty($deadlines)) {
            $admission_requirements_application .= '<h3>' . ($labels[ 'application_deadline' ] ?? 'application_deadline') . '</h3>';
            if (!empty($deadlines['germany'])) {
                $admission_requirements_application .= '<h4>' . ($labels[ 'application_deadline_germany' ] ?? 'application_deadline_germany') . '</h4>'
                    . '<ul class="wp-block-list">';
                foreach ($deadlines['germany'] as $deadline) {
                    $admission_requirements_application .= '<li itemprop="applicationDeadline">' . strip_tags($deadline) . '</li>';
                }
                $admission_requirements_application .= '</ul>';
            }
            if (!empty($deadlines['international'])) {
                $admission_requirements_application .= '<h4>' . ($labels[ 'application_deadline_international' ] ?? 'application_deadline_international') . '</h4>'
                     . '<ul class="wp-block-list">';
                foreach ($deadlines['international'] as $deadline) {
                    $admission_requirements_application .= '<li itemprop="applicationDeadline">' . strip_tags($deadline) . '</li>';
                }
                $admission_requirements_application .= '</ul>';
            }
        }

        if ( ! empty($language_skills)) {
            $admission_requirements_application .= '<h3>' . ($labels[ 'language_skills' ] ?? 'language_skills') . '</h3><ul class="wp-block-list">';
            foreach ($language_skills as $skill) {
                $admission_requirements_application .= '<li>' . $skill . '</li>';
            }
            $admission_requirements_application .= '</ul>';
        }

        if ( ! empty($content_related_master_requirements)) {
            $admission_requirements_application .= '<h3>' . ($labels[ 'content_related_master_requirements' ] ?? 'content_related_master_requirements') . '</h3>'
                                                   . $content_related_master_requirements;
        }

        if ( ! empty($admission_details)) {
            $admission_requirements_application .= '<h3>' . ($labels[ 'details_and_notes' ] ?? 'details_and_notes') . '</h3>';
            foreach ($admission_details as $detail) {
                $admission_requirements_application .= $detail;
            }
        }

        if (!empty($admission_more)) {
            $admission_requirements_application .= '<h3>' . __('Further information', 'fau-studium-display') . '</h3>';
            if (!empty($strings['links']['admission_more_info_intro']['text'])) {
                $admission_requirements_application .= $strings['links']['admission_more_info_intro']['text'];
            }
            $admission_requirements_application .= '<ul class="wp-block-list">';
            foreach ($admission_more as $more) {
                $admission_requirements_application .= '<li>' . $more . '</li>';
            }
            $admission_requirements_application .= '</ul>';

        }

        $attributes = [];
        $attributes = array_column($data['attribute'], 'name');
        $admission_requirements_application .= '</div>';
    }
} else {
    $admission_requirements_application = '';
}
$admission_requirements_application = str_replace('sizes="auto,', 'sizes="', $admission_requirements_application);

// Info Internationals
if (in_array('info_internationals_link', $items)) {
    /*if ($theme_family == 'fau-elemental') {
        $cta_internationals = do_blocks('<!-- wp:group {"className":"is-style-dark","layout":{"type":"constrained"}} -->
            <div class="width-full wp-block-group is-style-dark">
            <!-- wp:fau-elemental/fau-big-teaser {
            "headline":"' . ($labels['how_to_apply_internationals_title'] ?? 'how_to_apply_internationals_title') . '",
            "teaserText":"' . ($labels['all_information_internationals'] ?? 'all_information_internationals') . '",
            "linkText":"' . ($labels['button_internationals'] ?? 'button_internationals') . '",
            "linkUrl":"' . ($data['notes_for_international_applicants']['link_url'] ?? '') . '",
            "image":{"url":"' . $constants['internationals-image'] . '","alt":""}
            } /--></div>
            <!-- /wp:group -->');
    } else {*/
    $cta_internationals = '<div class="width-medium">'
                          . do_blocks(
                              '<!-- wp:rrze-elements/cta {
            "url":"' . $constants[ 'internationals-image' ] . '",
            "buttonUrl":"' . ($data[ 'notes_for_international_applicants' ][ 'link_url' ] ?? '') . '",
            "alt":"",
            "title":"' . ($labels[ 'how_to_apply_internationals_title' ] ?? 'how_to_apply_internationals_title') . '",
            "subtitle":"' . ($labels[ 'all_information_internationals' ] ?? 'all_information_internationals') . '",
            "buttonText":"' . ($labels[ 'button_internationals' ] ?? 'button_internationals') . '"
            } /-->'
                          )
                          . '</div>';
    /*}*/
} else {
    $cta_internationals = '';
}

// Apply now CTA + Button
$apply_now_cta = '';
$apply_now_button = '';
if (in_array('apply_now_link', $items) && ! empty($data[ 'apply_now_link' ][ 'link_url' ])) {
    $apply_now_title     = $constants[ 'apply-now-title' ];
    $apply_now_text      = $constants[ 'apply-now-text' ];
    $apply_now_link_text = ! empty($data[ 'apply_now_link' ][ 'link_text' ]) ? $data[ 'apply_now_link' ][ 'link_text' ] : $constants[ 'apply-now-link-text' ];
    $apply_now_link_url  = $data[ 'apply_now_link' ][ 'link_url' ];
    $apply_now_image     = $constants[ 'apply-now-image' ];
    if ( ! empty($apply_now_title . $apply_now_text . $apply_now_link_text . $apply_now_link_url . $apply_now_image)) {
        $apply_now_cta = '<div class="program-apply-now width-medium">'
                     . do_blocks(
                         '<!-- wp:rrze-elements/cta {"url":"' . esc_url($apply_now_image) . '","buttonUrl":"' . esc_url(
                             $apply_now_link_url
                         ) . '","alt":"","title":"' . esc_attr($apply_now_title) . '","subtitle":"' . esc_attr(
                             $apply_now_text
                         ) . '","buttonText":"' . esc_attr($apply_now_link_text) . '"} /-->'
                     )
                     . '</div>';
        if ($apply_now_image !== '') {
            $exif = exif_read_data($apply_now_image);
            if ($exif && isset($exif[ 'COMPUTED' ][ 'Copyright' ])) {
                //Filters::pushCopyright(esc_html($exif['COMPUTED']['Copyright']), 0);
                $image_credits[ $apply_now_image ] = esc_html($exif[ 'COMPUTED' ][ 'Copyright' ]);
            }
        }
        /*$apply_now_button_html = sprintf('<!-- wp:buttons {"className":"apply-now-button","layout":{"type":"flex","justifyContent":"center"}} --><div class="wp-block-buttons apply-now-button"><!-- wp:button {"className":"is-style-primary"} --><div class="wp-block-button is-style-primary"><a class="wp-block-button__link wp-element-button" href="%1$s">%2$s</a></div><!-- /wp:button --></div><!-- /wp:buttons -->',
            $apply_now_link_url,
            $apply_now_link_text
        );
        $apply_now_button = do_blocks($apply_now_button_html);*/
        $quicklinks[ 99 ] = '{"id":"","title":"' . $apply_now_link_text . '","description":"","url":"' . $apply_now_link_url . '","facultyColor":"default"}';
    }
}

// Student Advice
$student_advice = '';
if (in_array('student_advice', $items) || in_array('subject_specific_advice', $items)) {
    $class_student_advice = $theme_family == 'fau-elemental' ? '' : ' width-large ';

    /*$student_advice = '<div class="' . $class_student_advice . 'wp-block-group is-style-dark is-layout-constrained wp-block-group-is-layout-constrained"><section class="fau-list-item wp-block-fau-elemental-fau-teaser-grid"><div class="fau-teaser-grid teaser-grid layout-2s layout-2s-left">';

    // Button Student Advice
    if (in_array('student_advice', $items)) {
        $student_advice_img       = $constants[ 'general-student-advice-image' ] ?? '';
        $student_advice_text      = $descriptions[ 'main_student_advice' ] ?? '';
        $student_advice_link_text = $data[ 'student_advice' ][ 'link_text' ] ?? '';
        $student_advice_link_url  = $data[ 'student_advice' ][ 'link_url' ] ?? '';

        if ( ! empty($student_advice_img . $student_advice_text . $student_advice_link_text . $student_advice_link_url)) {
            $arialabledebyid = hash('md5', $student_advice_text);
            $student_advice .= '<a class="teaser-item-link teaser-item" href="' . $student_advice_link_url . '">
                <article class="post-teaser" tabindex="0" role="button" aria-labelledby="' . $arialabledebyid . '">
                    <div class="teaser-image-wrapper">
                        <div class="teaser-image">
                            <img decoding="async" src="' . $constants[ 'general-student-advice-image' ] . '" alt="" loading="lazy">
                        </div>
                    </div>
                    <div class="teaser-content-wrapper">
                        <div class="teaser-content">
                            <div class="content-column">
                                <h2 class="clamp-3" id="' . $arialabledebyid . '">' . $student_advice_link_text . '</h2>
                                <div class="excerpt clamp-3">
                                    <span class="visually-hidden">' . $student_advice_text . '</span>
                                    <span aria-hidden="true">' . $student_advice_text . '</span>
                                </div>
                            </div>
                            <div class="button-teaser">
                                <span class="wp-block-button__link icon-arrow-right">
                                    <span class="screen-reader-text">' . sprintf(__('Read more about %s', 'fau-studium-display'), $student_advice_link_text) . '</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            </a>';
            if ($student_advice_img !== '') {
                $exif = exif_read_data($student_advice_img);
                if ($exif && isset($exif['COMPUTED']['Copyright'])) {
                    //Filters::pushCopyright(esc_html($exif['COMPUTED']['Copyright']), 0);
                    $image_credits[$student_advice_img] = esc_html($exif['COMPUTED']['Copyright']);
                }
            }
        }
    }

    // Button Subject Specific Student Advice
    if (in_array('subject_specific_advice', $items)
        && (! empty($data[ 'subject_specific_advice' ][ 'link_text' ]) || ! empty($data[ 'subject_specific_advice' ][ 'name' ]))
        && ! empty($data[ 'subject_specific_advice' ][ 'link_url' ])) {
        $subject_specific_advice_img = $constants[ 'specific-student-advice-image' ] ?? '';
        if ($subject_specific_advice_img !== '') {
            $exif = exif_read_data($subject_specific_advice_img);
            if ($exif && isset($exif['COMPUTED']['Copyright'])) {
                //Filters::pushCopyright(esc_html($exif['COMPUTED']['Copyright']), 0);
                $image_credits[$subject_specific_advice_img] = esc_html($exif['COMPUTED']['Copyright']);
            }
        }
        $subject_specific_advice_text = $descriptions[ 'subject_specific_advice' ] ?? '';
        $subject_specific_advice_link_text = !empty($data[ 'subject_specific_advice' ][ 'link_text' ]) ? $data[ 'subject_specific_advice' ][ 'link_text' ] : (!empty($data[ 'subject_specific_advice' ][ 'name' ]) ? $data[ 'subject_specific_advice' ][ 'name' ] : '');
        $subject_specific_advice_link_url  = $data[ 'subject_specific_advice' ][ 'link_url' ];
        $arialabledebyid = hash('md5', $subject_specific_advice_text);

        $student_advice .= '<a class="teaser-item-link teaser-item" href="' . $subject_specific_advice_link_url . '">
                <article class="post-teaser" tabindex="0" role="button" aria-labelledby="' . $arialabledebyid . '">
                    <div class="teaser-image-wrapper">
                        <div class="teaser-image">
                            <img decoding="async" src="' . $subject_specific_advice_img . '" alt="" loading="lazy">
                        </div>
                    </div>
                    <div class="teaser-content-wrapper">
                        <div class="teaser-content">
                            <div class="content-column">
                                <h2 class="clamp-3" id="' . $arialabledebyid . '">' . $subject_specific_advice_link_text . '</h2>
                                <div class="excerpt clamp-3">
                                    <span class="visually-hidden">' . $subject_specific_advice_text . '</span>
                                    <span aria-hidden="true">' . $subject_specific_advice_text . '</span>
                                </div>
                            </div>
                            <div class="button-teaser">
                                <span class="wp-block-button__link icon-arrow-right">
                                    <span class="screen-reader-text">' . sprintf(__('Read more about %s', 'fau-studium-display'), $subject_specific_advice_link_text) . '</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </article>
            </a>';
    }

    $student_advice .= '</div></section></div>';*/

    //$student_advice = '<div class="' . $class_student_advice . 'wp-block-group is-style-dark is-layout-constrained wp-block-group-is-layout-constrained"><section class="fau-list-item wp-block-fau-elemental-fau-teaser-grid">';

    $advice_buttons = [];

    $student_advice_img       = $constants[ 'general-student-advice-image' ] ?? '';
    $student_advice_text      = $strings['links']['student_advice']['description'] ?? '';
    $student_advice_link_text = $strings['links']['student_advice'][ 'link_text' ] ?? $strings['links']['student_advice'][ 'name' ] ?? '';
    $student_advice_link_url  = $strings['links']['student_advice'][ 'link_url' ] ?? '';

    if ( ! empty($student_advice_link_text) && ! empty($student_advice_link_url)) {
        $advice_buttons[] = sprintf(
            '{"id":"","title":"%1$s","description":"%2$s","url":"%3$s","facultyColor":"default"}',
            $student_advice_link_text,
            $student_advice_text,
            $student_advice_link_url
        );
    }

    /*$subject_specific_advice_img = $constants[ 'specific-student-advice-image' ] ?? '';
    if ($subject_specific_advice_img !== '') {
        $exif = exif_read_data($subject_specific_advice_img);
        if ($exif && isset($exif['COMPUTED']['Copyright'])) {
            //Filters::pushCopyright(esc_html($exif['COMPUTED']['Copyright']), 0);
            $image_credits[$subject_specific_advice_img] = esc_html($exif['COMPUTED']['Copyright']);
        }
    }*/
    $subject_specific_advice_text      = $descriptions[ 'subject_specific_advice' ] ?? '';
    $subject_specific_advice_link_text = $data[ 'subject_specific_advice' ][0][ 'link_text' ] ?? $data[ 'subject_specific_advice' ][0][ 'name' ] ?? '';
    $subject_specific_advice_link_url  = $data[ 'subject_specific_advice' ][0][ 'link_url' ] ?? '';
    if ( ! empty($subject_specific_advice_link_text) && ! empty($subject_specific_advice_link_url)) {
        $advice_buttons[] = sprintf(
            '{"id":"","title":"%1$s","description":"%2$s","url":"%3$s","facultyColor":"default"}',
            $subject_specific_advice_link_text,
            $subject_specific_advice_text,
            $subject_specific_advice_link_url
        );
    }

    $subject_study_advice_text = $data['subject_study_advice_description'] ?? '';
    $subject_study_advice_link_text = __('Subject specific advice', 'fau-studium-display');
    $subject_study_advice_link_url = $data['subject_study_advice_url'] ?? '';
    if ( ! empty($subject_study_advice_text) && ! empty($subject_study_advice_link_url)) {
        $advice_buttons[] = sprintf(
            '{"id":"","title":"%1$s","description":"%2$s","url":"%3$s","facultyColor":"default"}',
            $subject_study_advice_link_text,
            $subject_study_advice_text,
            $subject_study_advice_link_url
        );
    }

    $student_advice .= do_blocks(
        '<div class="' . $class_student_advice . 'wp-block-group is-style-dark width-large"><!-- wp:columns -->
        <div class="wp-block-columns"><!-- wp:column -->
        <div class="wp-block-column"><!-- wp:image {"id":,"aspectRatio":"4/3","scale":"cover","sizeSlug":"large","linkDestination":"none","isDecorative":true,"align":"full","className":"is-style-medium","hasOverlay":false} -->
        <figure class="wp-block-image size-large is-style-medium"><img src="' . $student_advice_img . '" alt="" class="wp-image" style="aspect-ratio:4/3;object-fit:cover" role="none"/></figure>
        <!-- /wp:image --></div>
        <!-- /wp:column -->
        
        <!-- wp:column -->
        <div class="wp-block-column"><!-- wp:fau-elemental/fau-big-button {"teaserSize":"large","items":[' . implode(
            ",",
            $advice_buttons
        ) . '],"className":"fau-studium-display"} /--></div>
        <!-- /wp:column --></div>
        <!-- /wp:columns --></div>'
    );
    //$student_advice .= '</section></div>';

}

$useful_links = '';
// Links: Organizational
if (in_array('links.organizational', $items)) {
    $fields_organizational = [
        'infos_semester_start',
        'semester_dates',
        'semester_fees',
        'service_centers',
        'going_abroad',
    ];
    $links_organizational  = [];
    foreach ($fields_organizational as $item) {
        if ( ! empty($data['settings']['links'][ $item ][ 'link_text' ])
             && ! empty($data['settings']['links'][ $item ][ 'link_url' ])) {
            $links_organizational[ $item ] = '<a href="' . $data['settings']['links'][ $item ][ 'link_url' ] . '">' . $data['settings']['links'][ $item ][ 'link_text' ] . '</a>';
        }
    }
    if ( ! empty($links_organizational)) {
        $useful_links .= '<div class="useful-links-organizational">'
                         . '<p class="heading">' . ($labels[ 'organizational' ] ?? 'organizational') . '</p>'
                         . '<ul class="wp-block-list">';
        foreach ($links_organizational as $link) {
            $useful_links .= '<li>' . $link . '</li>';
        }
        $useful_links .= '</ul></div>';
    }
}

// Links: Downloads
if (in_array('links.downloads', $items)) {
    $fields_downloads = [
        'module_handbook',
        'examination_regulations'
    ];
    $links_downloads  = [];
    foreach ($fields_downloads as $item) {
        if ( ! empty($data[ $item ])) {
            $links_downloads[ $item ] = '<a href="' . $data[ $item ] . '">' . ($labels[ $item ] ?? $item) . '</a>';
        }
    }
    if ( ! empty($links_downloads)) {
        $useful_links .= '<div class="useful-links-downloads">'
                         . '<p class="heading">' . ($labels[ 'downloads' ] ?? 'downloads') . '</p>'
                         . '<ul class="wp-block-list">';
        foreach ($links_downloads as $link) {
            $useful_links .= '<li>' . $link . '</li>';
        }
        $useful_links .= '</ul></div>';
    }
}

if ( ! empty($student_advice . $useful_links)) {
    $student_advice_title = ($labels[ 'student_advice_more' ] ?? 'student_advice_more');
    $student_advice_id    = sanitize_title($student_advice_title);
    /*$quicklinks[3] = '<!-- wp:button -->
            <div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#' . $student_advice_id . '">' . $student_advice_title . '</a></div>
            <!-- /wp:button -->';*/
    $quicklinks[ 3 ] = '{"id":"","title":"' . $student_advice_title . '","description":"","url":"#' . $student_advice_id . '","facultyColor":"default"}';
}

// Links Additional
if (in_array('links.additional_information', $items)) {
    $fields_additional = [
        'url',
        'examinations_office', //
        'department',
        'faculty', ///
        'student_initiatives',//
    ];

    $links_additional = [];
    foreach ($fields_additional as $item) {
        switch ($item) {
            case 'url':
            case 'department':
                if ( ! empty($data[ $item ])) {
                    $links_additional[ $item ] = '<a href="' . $data[ $item ] . '">' . ($labels[ $item ] ?? $item) . '</a>';
                }
                break;
            case 'examinations_office':
                if ( ! empty($data[ $item ][0][ 'link_text' ])
                     && ! empty($data[ $item ][0][ 'link_url' ])) {
                    $links_additional[ $item ] = '<a href="' . $data[ $item ][0][ 'link_url' ] . '">' . $data[ $item ][0][ 'link_text' ] . '</a>';
                }
                break;
            case 'student_initiatives':
                if ( ! empty($data['settings']['links'][ $item ][ 'link_text' ])
                     && ! empty($data['settings']['links'][ $item ][ 'link_url' ])) {
                    $links_additional[ $item ] = '<a href="' . $data['settings']['links'][ $item ][ 'link_url' ] . '">' . $data['settings']['links'][ $item ][ 'link_text' ] . '</a>';
                }
                break;
            case 'faculty':
                $links_faculty = [];
                foreach ($data[ $item ] as $faculty) {
                    if ( ! empty($faculty[ 'link_text' ])
                         && ! empty($faculty[ 'link_url' ])) {
                        $links_faculty[] = '<a href="' . $faculty[ 'link_url' ] . '">' . $faculty[ 'link_text' ] . '</a>';
                    }
                }
                $links_additional[ $item ] = implode(', ', $links_faculty);
                break;
        }
    }
    if ( ! empty($links_additional)) {
        $useful_links .= '<div class="useful-links-additional">'
                         . '<p class="heading">' . ($labels[ 'additional_information' ] ?? 'additional_information') . '</p>'
                         . '<ul class="wp-block-list">';
        foreach ($links_additional as $link) {
            $useful_links .= '<li>' . $link . '</li>';
        }
        $useful_links .= '</ul></div>';
    }
}

// Benefits @FAU
if (in_array('benefits', $items)) {
    $benefits_fau_image = $constants[ 'benefits-fau-image' ];
    $benefits_fau       = '<div class="benefits width-full"><div class="wp-block-fau-elemental-fau-meta-headline">' . ($labels[ 'studies' ] ?? 'studies') . '</div>';

    if ($theme_family == 'fau-elemental') {
        $benefits_fau .= do_blocks(
            '<div class="width-large"><!-- wp:fau-elemental/fau-big-teaser {
                                "headlineLevel":"h2",
                                "headline":"' . $constants[ 'benefits-fau-title' ] . '",
                                "teaserText":"' . $constants[ 'benefits-fau-text' ] . '",
                                "image":{"url":"' . $benefits_fau_image . '","alt":""}
                                } /--></div>'
        );
        if ($benefits_fau_image !== '') {
            $exif = exif_read_data($benefits_fau_image);
            if ($exif && isset($exif[ 'COMPUTED' ][ 'Copyright' ])) {
                //Filters::pushCopyright(esc_html($exif['COMPUTED']['Copyright']), 0);
                $image_credits[ $benefits_fau_image ] = esc_html($exif[ 'COMPUTED' ][ 'Copyright' ]);
            }
        }
    } else {
        $benefits_fau .= do_blocks(
            '<div class="width-large"><!-- wp:media-text {
        "mediaPosition":"right",
        "mediaId":0,
        "mediaLink":"' . $benefits_fau_image . '",
        "mediaType":"image",
        "mediaWidth":50,
        "style":{"spacing":{"margin":{"right":"0","left":"0","top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}}} -->
        <div class="wp-block-media-text has-media-on-the-right is-stacked-on-mobile" style="margin-top:var(--wp--preset--spacing--60);margin-right:0;margin-bottom:var(--wp--preset--spacing--60);margin-left:0;grid-template-columns:auto 50%"><div class="wp-block-media-text__content">
        <!-- wp:heading --><h2 class="wp-block-heading">' . $constants[ 'benefits-fau-title' ] . '</h2><!-- /wp:heading -->
        <!-- wp:paragraph {"placeholder":"Content…"} --><p>' . $constants[ 'benefits-fau-text' ] . '</p><!-- /wp:paragraph --></div>
        <figure class="wp-block-media-text__media"><img src="' . $benefits_fau_image . '" alt="" class="wp-image-0 size-full"/></figure></div>
        <!-- /wp:media-text --></div>'
        );
    }

    $benefits_fau .= do_blocks(
        '<!-- wp:rrze-elements/iconbox-row -->
                            <!-- wp:rrze-elements/rrze-iconbox {"title":"' . __(
            'More than 275',
            'fau-studium-display'
        ) . '","description":"' . __('degree programs', 'fau-studium-display') . '","materialSymbol":"school"} /-->
                            <!-- wp:rrze-elements/rrze-iconbox {"title":"' . __(
            'International',
            'fau-studium-display'
        ) . '","description":"' . __('partnerships', 'fau-studium-display') . '","materialSymbol":"language"} /-->
                            <!-- wp:rrze-elements/rrze-iconbox {"title":"' . __(
            'Close ties',
            'fau-studium-display'
        ) . '","description":"' . __('to industry', 'fau-studium-display') . '","materialSymbol":"handshake"} /-->
                            <!-- wp:rrze-elements/rrze-iconbox {"title":"' . __(
            "Cooperative bachelor's program",
            'fau-studium-display'
        ) . '","description":"' . __('available', 'fau-studium-display') . '","materialSymbol":"join_left"} /-->
                            <!-- /wp:rrze-elements/iconbox-row -->'
    );
    $benefits_fau .= '</div>';
} else {
    $benefits_fau = '';
}


/*
 * HTML Output
 */

print Utils::get_faubox_file_list('https://faubox.rrze.uni-erlangen.de/getlink/fiKr9dCXhuL8Z8eoGiqC26/');

?>
<section class="fau-studium-display degree-program-full" itemtype="https://schema.org/EducationalOccupationalProgram"
         itemscope>

    <?php
    echo $thumbnail; ?>

    <div class="program-content">

        <header class="program-header width-small">
            <?php
            echo $title . $subtitle . $meta_data ?>
        </header>

        <?php
        // Entry text
        echo $entry_text;

        // Apply now button
        //echo $apply_now_button;

        // Fact sheet
        echo $fact_sheet;

        // Quicklinks
        if ( ! empty($quicklinks)) {
            ksort($quicklinks);
            echo '<div class="quicklinks width-large">';
            //echo do_blocks('<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"space-between","orientation":"horizontal"}} --><div class="wp-block-buttons">' . implode('', $quicklinks) . '</div><!-- /wp:buttons -->');
            echo do_blocks(
                '<!-- wp:fau-elemental/fau-big-button {"items":[' . implode(
                    ',',
                    $quicklinks
                ) . ']} /-->'
            );
            echo '</div>';
        }

        // Details / content
        echo $content;

        // Videos
        echo $videos;

        if ( ! empty($cta_internationals . $admission_requirements_application . $apply_now_cta)) {
            echo '<div class="wp-block-fau-elemental-fau-meta-headline" id="' . $admission_requirements_application_id . '">' . $admission_requirements_application_title . '</div>';
        }

        // Internationals
        //echo $cta_internationals;

        // Admission
        if ( ! empty($admission_requirements_application)) {
            echo $admission_requirements_application;
        }

        // Apply now CTA
        echo $apply_now_cta;

        // Student advice + more
        if ( ! empty($student_advice . $useful_links)) {
            echo '<div class="student-advice-more is-style-dark width-full">'
                 . '<div class="wp-block-fau-elemental-fau-meta-headline" id="' . $student_advice_id . '">' . $student_advice_title . '</div>';

            // Student advice
            if ( ! empty($student_advice)) {
                echo $student_advice;
            }

            // Useful Links
            if ( ! empty($useful_links)) {
                echo '<div class="useful-links width-large">'
                     . '<h2>' . ($labels[ 'useful_links' ] ?? 'useful_links') . '</h2>'
                     . $useful_links
                     . '</div>';
            }

            echo '</div>';
        }

        // FAU benefits
        echo $benefits_fau;


        echo '<div class="post-meta ">
    <div class="post-meta-wrapper">
        <div class="post-meta-inner">';
        // Last modified
        if ( ! empty($data[ 'modified' ])) {
            echo '<div class="post-last-update">
                <span class="date-label">' . __('Last modified', 'fau-studium-display') . ': </span>
                <time datetime="' . esc_html($data[ 'modified' ]) . '" class="post-date">'
                 . wp_date(
                     get_option('date_format') . ' - ' . get_option('time_format'),
                     strtotime($data[ 'modified' ])
                 )
                 . '</time>
            </div>';
        }
        // Image credits
        if ( ! empty($image_credits)) {
            echo '<div class="image-credits"><span class="copyright-info-label">' . __(
                    'Image sources',
                    'fau-studium-display'
                ) . ': <ul>';
            $i = 1;
            foreach ($image_credits as $url => $image_credit) {
                echo '<li><a href="' . $url . '">' . $image_credit . '</a> <sup>' . $i . '</sup></li>';
                $i++;
            }
            echo '</ul></div>';
        }
        echo '</div>
    </div>
</div>';


        ?>

    </div>

</section>

<?php