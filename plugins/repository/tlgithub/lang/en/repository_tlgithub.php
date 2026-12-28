<?php
$string['pluginname']='GitHub releases';
$string['configplugin']='Configure GitHub releases';
$string['tlgithub:view']='Browse GitHub release ZIPs';
$string['clientid']='GitHub app client ID';
$string['clientiddesc']='Create a GitHub App with Device flow enabled, read-only Contents and Metadata permissions, then install it for the repositories you want to browse. Enter its client ID here. Each Moodle user connects their own GitHub account.';
$string['connect']='Connect your GitHub account';
$string['notconfigured']='A site administrator must configure the GitHub app client ID in repository settings first.';
$string['downloadfailed']='GitHub could not provide a complete ZIP. The download was aborted and the partial file removed. Refresh the file picker or reconnect GitHub before retrying.';
$string['apifailed']='GitHub could not complete this request. Check the account connection, repository access and GitHub rate limits.';
$string['privacy:metadata:preference']='Encrypted GitHub access and refresh tokens for the connected Moodle user.';
$string['privacy:metadata:github']='GitHub receives API requests to list repositories/releases and download the selected release ZIP.';
$string['privacy:metadata:github:token']='Your GitHub authorization token.';
$string['privacy:metadata:github:repository']='The repository and release asset you select.';

$string['oauth_incorrect_client_credentials']='GitHub rejected the Client ID. Use the Client ID from the GitHub App general settings, not its numeric App ID or a client secret.';
$string['oauth_invalid_client']=$string['oauth_incorrect_client_credentials'];
$string['oauth_device_flow_disabled']='Enable Device flow in your GitHub App settings, then reconnect.';
$string['oauth_invalid_scope']='GitHub rejected the requested authorization scope. Check the configured app type.';
