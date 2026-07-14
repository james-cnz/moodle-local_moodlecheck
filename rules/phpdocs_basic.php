<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Registering rules for phpdocs checking
 *
 * @package    local_moodlecheck
 * @copyright  2012 Marina Glancy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

local_moodlecheck_registry::add_rule('noinlinephpdocs')->set_callback('local_moodlecheck_noinlinephpdocs');
local_moodlecheck_registry::add_rule('phpdocsinvalidinlinetag')->set_callback('local_moodlecheck_phpdocsinvalidinlinetag');
local_moodlecheck_registry::add_rule('phpdocsuncurlyinlinetag')->set_callback('local_moodlecheck_phpdocsuncurlyinlinetag');
local_moodlecheck_registry::add_rule('phpdoccontentsinlinetag')->set_callback('local_moodlecheck_phpdoccontentsinlinetag');

/**
 * Checks that no comment starts with three or more slashes
 *
 * @param local_moodlecheck_file $file
 * @return array of found errors
 */
function local_moodlecheck_noinlinephpdocs(local_moodlecheck_file $file) {
    $errors = [];
    foreach ($file->get_all_phpdocs() as $phpdocs) {
        if ($phpdocs->is_inline()) {
            $errors[] = ['line' => $phpdocs->get_line_number($file)];
        }
    }
    return $errors;
}

/**
 * Check that all the inline phpdoc tags found are valid
 *
 * @param local_moodlecheck_file $file
 * @return array of found errors
 */
function local_moodlecheck_phpdocsinvalidinlinetag(local_moodlecheck_file $file) {
    $errors = [];
    foreach ($file->get_all_phpdocs() as $phpdocs) {
        if ($inlinetags = $phpdocs->get_inline_tags(false)) {
            foreach ($inlinetags as $inlinetag) {
                if (!in_array($inlinetag, local_moodlecheck_phpdocs::$inlinetags)) {
                    $errors[] = [
                        'line' => $phpdocs->get_line_number($file, '@' . $inlinetag),
                        'tag' => '@' . $inlinetag, ];
                }
            }
        }
    }
    return $errors;
}

/**
 * Check that all the valid inline tags are properly enclosed with curly brackets
 * @param local_moodlecheck_file $file
 * @return array of found errors
 */
function local_moodlecheck_phpdocsuncurlyinlinetag(local_moodlecheck_file $file) {
    $errors = [];
    foreach ($file->get_all_phpdocs() as $phpdocs) {
        if ($inlinetags = $phpdocs->get_inline_tags(false)) {
            $curlyinlinetags = $phpdocs->get_inline_tags(true);
            // The difference will tell us which ones are nor enclosed by curly brackets.
            foreach ($curlyinlinetags as $remove) {
                foreach ($inlinetags as $k => $v) {
                    if ($v === $remove) {
                        unset($inlinetags[$k]);
                        break;
                    }
                }
            }
            foreach ($inlinetags as $inlinetag) {
                if (in_array($inlinetag, local_moodlecheck_phpdocs::$inlinetags)) {
                    $errors[] = [
                        'line' => $phpdocs->get_line_number($file, ' @' . $inlinetag),
                        'tag' => '@' . $inlinetag, ];
                }
            }
        }
    }
    return $errors;
}

/**
 * Check that all the valid inline curly tags have correct contents.
 *
 * @link https://docs.phpdoc.org/3.0/guide/references/phpdoc/inline-tags/link.html#link phpDocumentor@link
 * @link https://docs.phpdoc.org/3.0/guide/references/phpdoc/tags/see.html#see          phpDocumentor@see
 * @param local_moodlecheck_file $file
 * @return array of found errors
 */
function local_moodlecheck_phpdoccontentsinlinetag(local_moodlecheck_file $file) {
    $errors = [];
    foreach ($file->get_all_phpdocs() as $phpdocs) {
        if ($curlyinlinetags = $phpdocs->get_inline_tags(true, true)) {
            foreach ($curlyinlinetags as $curlyinlinetag) {
                // Split into tag and URL/FQSEN. Limit of 3 because the 3rd part can be the description.
                list($tag, $uriorfqsen) = explode(' ', $curlyinlinetag, 3);
                if (in_array($tag, local_moodlecheck_phpdocs::$inlinetags)) {
                    switch ($tag) {
                        case 'link':
                            // Must be a correct URL with optional description.
                            if (!filter_var($uriorfqsen, FILTER_VALIDATE_URL)) {
                                $errors[] = [
                                    'line' => $phpdocs->get_line_number($file, ' {@' . $curlyinlinetag),
                                    'tag' => '{@' . $curlyinlinetag . '}', ];
                            }
                            break;
                        case 'see': // Must be 1-word (with some chars allowed - FQSEN only.
                            if (str_word_count($uriorfqsen, 0, '\()-_:>$012345789') !== 1) {
                                $errors[] = [
                                    'line' => $phpdocs->get_line_number($file, ' {@' . $curlyinlinetag),
                                    'tag' => '{@' . $curlyinlinetag . '}', ];
                            }
                            break;
                    }
                }
            }
        }
    }
    return $errors;
}
