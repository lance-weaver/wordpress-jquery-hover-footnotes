<?php

/*
Plugin Name: JQuery Hover Footnotes
Plugin URI: https://gatheredin.one/961/footnote-plugin-test-page/
Description: Lets you add footnotes with qualifiers of your choosing, then dynamically displays them when you hover over (desktop) or tap (mobile).
Author: Lance Weaver
Version: 2.4
License: GPLv2
*/

/*
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; version 2 of the License.
see readme.txt for more licence info
based on GNU code from YaFootnotes wordpress plugin. (c) stratosg, http://www.stratos.me
see http://codex.wordpress.org/Administration_Menus for edit guidance

CHANGELOG v2.4
- Updated the remaining Plugin URI / website links (site moved from
  restoredisrael.org to gatheredin.one): Plugin URI header, admin panel
  "Consult the website" link, readme site link, and readme Contact section.

CHANGELOG v2.3
- Updated the donation link (site moved from restoredisrael.org to gatheredin.one).
  Also fixed the admin-panel donate link, which was a relative href and would
  resolve incorrectly depending on the current admin page.

CHANGELOG v2.2
- Added a "Settings" link on the Plugins list page, next to Activate/Deactivate.

CHANGELOG v2.1
- Security fix: added nonce verification (check_admin_referer) and capability
  check (current_user_can('manage_options')) before saving settings, closing
  a CSRF hole that allowed unauthenticated option tampering via the settings form.
- Escaped all output in the admin panel with esc_attr() / esc_html().
- Fixed deprecated PHP hash (#) comment syntax replaced with // or block comments.
- Replaced deprecated add_options() calls with proper is_admin() conditional.
- Replaced deprecated wp_enqueue_script/style hooks: now uses 'wp_enqueue_scripts' action.
- Mobile support: tap to open/close footnote popup.
- Desktop fix: clicking footnote ref mark now shows popup instead of scrolling page.
- Popup windows stay on screen on mobile (70% max width, scrollable vertically).
*/


// ── ADMIN AREA ──────────────────────────────────────────────────────────────

if ( is_admin() ) {

    // Add default options to db if they don't already exist.
    // add_option() is a no-op if the key already exists — safe to call on every load.
    add_option( 'jqfoot_anchor_open',  '<sup>[' );
    add_option( 'jqfoot_anchor_close', ']</sup>' );
    add_option( 'jqfoot_title',        'Footnotes' );
    add_option( 'jqfoot_backimg',      '&crarr;' );
    add_option( 'jqfoot_hidefnlist',   false );
    add_option( 'jqfoot_nohover',      false );

    // Register the admin options page
    if ( ! function_exists( 'jqFootnotes_add_options' ) ) {
        function jqFootnotes_add_options() {
            if ( function_exists( 'add_options_page' ) ) {
                add_options_page(
                    'jQuery Hover Footnotes',
                    'jQ Footnotes',
                    'manage_options',           // use capability string, not legacy integer
                    basename( __FILE__ ),
                    'jQFootnotes_options_subpanel'
                );
            }
        }
    }

    add_action( 'admin_menu', 'jqFootnotes_add_options' );

} // end is_admin()


// ── PLUGIN LIST "SETTINGS" LINK ──────────────────────────────────────────────

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'jqFootnotes_plugin_action_links' );
function jqFootnotes_plugin_action_links( $links ) {
    $settings_url  = admin_url( 'options-general.php?page=' . basename( __FILE__ ) );
    $settings_link = '<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}


function jqFootnotes_options_subpanel() {

    // Security: verify nonce and capability before saving
    if ( isset( $_POST['info_update'] ) ) {
        check_admin_referer( 'jqfootnotes_save_options' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( __( 'You do not have permission to do this.' ) );
        }
        update_option( 'jqfoot_anchor_open',  sanitize_text_field( $_POST['jqfootnotes_anchor_open'] ) );
        update_option( 'jqfoot_anchor_close', sanitize_text_field( $_POST['jqfootnotes_anchor_close'] ) );
        update_option( 'jqfoot_title',        sanitize_text_field( $_POST['jqfootnotes_title'] ) );
        update_option( 'jqfoot_backimg',      wp_kses_post( $_POST['jqfootnotes_backimg'] ) );
        update_option( 'jqfoot_hidefnlist',   isset( $_POST['jqfootnotes_hidefnlist'] ) );
        update_option( 'jqfoot_nohover',      isset( $_POST['jqfootnotes_nohover'] ) );
        echo '<div class="updated"><p><strong>' . esc_html__( 'Options saved.', 'jQ Footnotes' ) . '</strong></p></div>';
    }
    ?>
    <div class="wrap">
        <div id="icon-options-general" class="icon32"><br /></div>
        <h2>jQuery Hover Footnotes Settings</h2>

        <!-- Donate Blurb -->
        <div style="border:1px solid #6d6;border-radius:5px;background-color:#efe;padding:10px;">
            <table cellpadding="0" cellspacing="0">
                <tr>
                    <td valign="middle" align="left" width="110">
                        <a href="https://gatheredin.one/1055/donations/" target="_blank"><img src="https://www.paypal.com/en_US/i/btn/btn_donateCC_LG.gif" alt="Donate" /></a>
                    </td>
                    <td valign="top" align="left">
                        <strong>Any donation is appreciated.</strong> Donations can be done securely through PayPal.<br />
                        <small>If you find my plugins useful, please consider donating to the cause, or leaving a nice comment on my donation page. :)</small><br />
                        <small>Even $1 would make me feel warm, fuzzy and more motivated to further develop free plugins.</small>
                    </td>
                </tr>
            </table>
        </div>

        <form method="post">
            <?php wp_nonce_field( 'jqfootnotes_save_options' ); ?>

            <table class="form-table">

                <h3>Important Notes</h3>
                <ul>
                    <li>Consult the <a href="https://gatheredin.one/961/footnote-plugin-test-page/" target="_blank">website</a> for instructions on how to create footnotes.</li>
                    <li>You can leave these as the default values. If footnotes stop working after a change, revert to the default.</li>
                </ul>

                <h3>General Settings</h3>

                <tr valign="top">
                    <th scope="row">Footnote Ref Marks</th>
                    <td>
                        <input type="text" name="jqfootnotes_anchor_open"  size="20" value="<?php echo esc_attr( get_option( 'jqfoot_anchor_open' ) ); ?>" /> &nbsp;&nbsp;
                        <input type="text" name="jqfootnotes_anchor_close" size="20" value="<?php echo esc_attr( get_option( 'jqfoot_anchor_close' ) ); ?>" />
                        <br />Default format is a superscript like <sup>[1]</sup>. You can also use <sup>1</sup> or [1]. Beware that complex qualifiers may break the plugin.
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Footnote List Heading</th>
                    <td>
                        <input type="text" name="jqfootnotes_title" size="50" value="<?php echo esc_attr( get_option( 'jqfoot_title' ) ); ?>" />
                        <br />Title of the footnote section at the bottom of the page. Default: 'Footnotes'.
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Back Symbol</th>
                    <td>
                        <input type="text" name="jqfootnotes_backimg" size="50" value="<?php echo esc_attr( get_option( 'jqfoot_backimg' ) ); ?>" />
                        <br />Symbol or link to return to the text. Default: &crarr; (&#38;crarr;). Can also be &#38;uarr; or an image tag. Type ANSI characters — do not paste.
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Hide Footnotes</th>
                    <td>
                        <input type="checkbox" name="jqfootnotes_hidefnlist" <?php checked( get_option( 'jqfoot_hidefnlist' ), true ); ?> />
                        Hide footnotes at the bottom of the page. (They will still display in hover/tap popups.)
                    </td>
                </tr>

                <tr valign="top">
                    <th scope="row">Disable Hovering</th>
                    <td>
                        <input type="checkbox" name="jqfootnotes_nohover" <?php checked( get_option( 'jqfoot_nohover' ), true ); ?> />
                        Disables all JS/CSS so jQuery popups do not display. Users must click a reference mark to jump to the footnote list below. (The Hide Footnotes option above must be <strong>unchecked</strong> if you enable this.)
                    </td>
                </tr>

            </table>

            <div class="submit">
                <input type="submit" name="info_update" class="button-primary" value="<?php esc_attr_e( 'Save Changes' ); ?>" />
            </div>

        </form>
    </div>
    <?php
}


// ── FRONT-END SCRIPTS ────────────────────────────────────────────────────────

// Use the 'wp_enqueue_scripts' action (correct hook for front-end assets).
// The old pattern of calling wp_enqueue_script() at the top level (outside any hook)
// is deprecated and causes assets to load on admin pages unintentionally.

function jqFootnotes_enqueue_assets() {
    if ( get_option( 'jqfoot_nohover' ) != true ) {
        wp_enqueue_script(
            'footnote_js',
            plugins_url( '/footnote-voodoo.js', __FILE__ ),
            array( 'jquery' ),
            '2.4',
            true   // load in footer — avoids render-blocking and ensures DOM is ready
        );
        wp_enqueue_style(
            'footnote_css',
            plugins_url( '/footnote-voodoo.css', __FILE__ ),
            array(),
            '2.4'
        );
    }
}
add_action( 'wp_enqueue_scripts', 'jqFootnotes_enqueue_assets' );


// ── CONTENT FILTER ───────────────────────────────────────────────────────────

function jqFootnotes( $data ) {

    $before_anchor  = get_option( 'jqfoot_anchor_open' );
    $after_anchor   = get_option( 'jqfoot_anchor_close' );
    $footnotes_title = get_option( 'jqfoot_title' );
    $back_image     = get_option( 'jqfoot_backimg' );
    $hide_fnlist    = ( get_option( 'jqfoot_hidefnlist' ) ) ? 'style="display:none;"' : 'style="display:inherit;"';

    $foots = array();
    preg_match_all( '/\{\{([^}]+)\}\}/', $data, $foots );

    if ( count( $foots[0] ) !== 0 ) {

        $foots_text = array();

        foreach ( $foots[0] as $foot ) {
            $foot_num   = trim( $foot, '{}' );
            $foot_delim = '[[' . $foot_num . ']]';
            $foot_start = strpos( $data, $foot_delim ) + strlen( $foot_delim );
            $foot_end   = strpos( $data, $foot_delim, $foot_start );

            $foots_text[] = array( substr( $data, $foot_start, $foot_end - $foot_start ), $foot_num );

            // Remove the footnote body from inline text
            $data = substr_replace( $data, '', $foot_start - strlen( $foot_delim ), $foot_end - $foot_start + ( 2 * strlen( $foot_delim ) ) );

            // Insert inline reference mark link.
            // href points to the footnote anchor in the list below (for no-JS / no-hover fallback).
            // The JS layer intercepts clicks and taps to show the popup instead of scrolling.
            $data = str_replace(
                '{{' . $foot_num . '}}',
                '<a class="fn-ref-mark" href="#footnote-' . esc_attr( $foot_num ) . '" id="refmark-' . esc_attr( $foot_num ) . '">' . $before_anchor . $foot_num . $after_anchor . '</a>',
                $data
            );
        }

        // Footnote list heading
        $data .= '<br /><br /><div id="footnote-list" ' . $hide_fnlist . '>';
        $data .= '<span id="fn-heading">' . esc_html( $footnotes_title ) . '</span>';
        $data .= ' &nbsp;&nbsp;&nbsp;(' . $back_image . ' returns to text)<br /><ol>';

        foreach ( $foots_text as $foot_text ) {
            $data .= '<li id="footnote-' . esc_attr( $foot_text[1] ) . '" class="fn-text">';
            $data .= trim( $foot_text[0] );
            $data .= '<a href="#refmark-' . esc_attr( $foot_text[1] ) . '">' . $back_image . '</a>';
            $data .= '</li>';
        }

        $data .= '</ol></div>';
    }

    return $data;
}

add_filter( 'the_content', 'jqFootnotes', 1, 1 );
