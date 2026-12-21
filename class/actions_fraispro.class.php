<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    class/actions_fraispro.class.php
 * \ingroup fraispro
 * \brief   Hooks of the module
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';
dol_include_once('/fraispro/lib/fraispro.lib.php');

/**
 * Class ActionsFraispro
 */
class ActionsFraispro extends CommonHookActions
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var string[] Errors
	 */
	public $errors = array();

	/**
	 * @var mixed[] Hook results. Propagated to $hookmanager->resArray for later reuse
	 */
	public $results = array();

	/**
	 * @var ?string String displayed by executeHook() immediately after return
	 */
	public $resprints;

	/**
	 * Constructor
	 *
	 * @param	DoliDB	$db		Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Open the files of a receipt (document.php, viewimage.php) to the users who reach this receipt
	 *
	 * Without this hook the core refuses them all to a user who is not an administrator.
	 *
	 * @param	array<string,mixed>	$parameters		Hook metadata: modulepart, original_file (full path), entity, fuser, mode
	 * @param	?CommonObject		$object			Not used
	 * @param	?string				$action			Not used
	 * @param	HookManager			$hookmanager	Hook manager
	 * @return	int									0 to keep the answer of the core, 1 when the access is granted
	 */
	public function checkSecureAccess($parameters, &$object, &$action, $hookmanager)
	{
		global $conf;

		if ($parameters['modulepart'] != 'fraispro') {
			return 0;
		}

		$entity = $parameters['entity'];
		$root = (empty($conf->fraispro->multidir_output[$entity]) ? $conf->fraispro->dir_output : $conf->fraispro->multidir_output[$entity]).'/';
		if (strpos($parameters['original_file'], $root) !== 0) {
			return 0;
		}

		$folders = explode('/', substr($parameters['original_file'], strlen($root)));
		if (array_intersect(array('', '.', '..'), $folders)) {
			return 0;
		}

		// The Documents tab stores its files under fraisproreceipt/<ref>, the application under <ref>
		if ($folders[0] == 'fraisproreceipt') {
			array_shift($folders);
		}
		$folder = $folders[0].(($folders[0] == 'tmp' && isset($folders[1])) ? '/'.$folders[1] : '');

		if (count($folders) < 2 || !fraisproIsReceiptFolderReachable($parameters['fuser'], $folder, $parameters['mode'] == 'read' ? 'read' : 'write')) {
			return 0;
		}

		$this->results['accessallowed'] = 1;

		return 1;
	}
}
