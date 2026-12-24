<div class="bar"><h1>Users</h1><button id="add" class="primary" hidden>+ Add user</button></div>
<div class="filters">
    <input type="search" id="search" aria-label="Search by name or email" placeholder="Search name or email" maxlength="150">
    <select id="unitFilter" aria-label="Filter by unit"><option value="">All units</option></select>
    <select id="roleFilter" aria-label="Filter by role"><option value="">All roles</option></select>
    <button id="refresh">Refresh</button>
</div>
<p id="notice" role="status"></p>
<div class="table">
    <table>
        <thead><tr><th><button data-sort="name">Name ↕</button></th><th><button data-sort="email">Email ↕</button></th><th>Role</th><th>Unit</th><th>Department</th><th>Actions</th></tr></thead>
        <tbody id="rows"><tr><td colspan="6">Loading users…</td></tr></tbody>
    </table>
</div>
<x-pager summary="count" previous="prev" next="next" size="userSize" />
<dialog id="editor" aria-labelledby="heading">
    <form id="userForm">
        <h2 id="heading">Add user</h2>
        <label for="fullName">Name</label><input id="fullName" name="name" required maxlength="150">
        <label for="mail">Email</label><input id="mail" type="email" name="email" required maxlength="254">
        <div id="passwordBox">
            <label for="newPassword">Password</label>
            <input id="newPassword" type="password" name="password" autocomplete="new-password" minlength="8" required>
            <small>Use 8 or more characters with uppercase, lowercase, a number and a symbol.</small>
        </div>
        <fieldset id="roles"><legend>Role</legend><div id="choices"></div></fieldset>
        <label for="unit">Unit</label><select id="unit" name="unit_id" required></select>
        <label for="department">Department</label><select id="department" name="department_id" required></select>
        <p id="editorError" role="alert" class="error"></p>
        <div class="actions"><button type="button" id="cancel">Cancel</button><button class="primary" id="save">Save user</button></div>
    </form>
</dialog>
<dialog id="confirm" aria-labelledby="deleteHeading">
    <h2 id="deleteHeading">Delete user?</h2><p id="question"></p>
    <div class="actions"><button id="keep">Cancel</button><button id="remove" class="danger">Delete user</button></div>
</dialog>

