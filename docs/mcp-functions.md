# Moodle MCP functions

Create one restricted service with short name `truelearners_mcp` and add the functions below that you need. Create a token for an authorized account. The account needs `webservice/rest:use` and the capabilities each function requires. A Moodle site administrator has admin capabilities, but the dedicated service still controls which functions a token can call. Choose **Site administration → Server → Web services → API documentation** for the installed site’s exact function list.

| Task | Functions to add |
| --- | --- |
| Inspect the connection | `core_webservice_get_site_info` |
| Browse or find courses | `core_course_get_courses`, `core_course_search_courses`, `core_course_get_contents`, `core_course_get_categories` |
| Create and edit courses | `core_course_create_courses`, `core_course_update_courses` |
| Manage categories | `core_course_create_categories`, `core_course_update_categories`, `core_course_delete_categories` |
| Manage accounts | `core_user_get_users`, `core_user_create_users`, `core_user_update_users`, `core_user_delete_users` |
| Manage enrollment | `core_enrol_get_enrolled_users`, `enrol_manual_enrol_users`, `enrol_manual_unenrol_users` |
| Assign and remove roles | `core_role_assign_roles`, `core_role_unassign_roles` |
| Manage groups | `core_group_create_groups`, `core_group_get_course_groups`, `core_group_add_group_members`, `core_group_delete_group_members` |
| Permanently delete courses | `core_course_delete_courses` |
| Install or upgrade plugins or theme code | Use Moodle’s plugin installer or the hosting deployment process. |

A service cannot grant administrator permissions. Moodle has no wildcard function that grants access to every operation. The bridge runs each allowed function as the token holder and applies Moodle’s native capability checks. Authorize destructive functions only for workflows where you intend to use them, and grant them in a service with a dedicated token.

The endpoint is `https://YOUR-MOODLE-HOST/local/trueagent/mcp.php`. Enable it under **Site administration → Plugins → Local plugins → TrueAgent search and MCP**. Send the Moodle service token in the `Authorization: Bearer` header. In Codex, set `url` to the endpoint and `bearer_token_env_var` to the environment variable containing the token. Existing clients can use the old theme URL after the local plugin is installed.

Test a read operation on staging. Revoke the token under Manage tokens to remove its access across all Moodle web service transports. Disabling the search plugin’s MCP setting disables that endpoint alone.
