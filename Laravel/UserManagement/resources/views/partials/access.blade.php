<section id="access" hidden>
    <div class="bar"><h1 id="title"></h1><button id="addGroup" class="primary" hidden>+ Add group</button></div>
    <div class="filters">
        <input type="search" id="query" aria-label="Search" maxlength="150">
        <select id="module" aria-label="Filter by module"></select>
        <select id="role" aria-label="Filter by group"></select>
        <button id="reload">Refresh</button>
    </div>
    <p id="feedback" role="status"></p>
    <div class="table"><table><thead><tr id="columns"></tr></thead><tbody id="items"></tbody></table></div>
    <x-pager summary="info" previous="back" next="forward" size="accessSize" />
    <dialog id="groupDialog" aria-labelledby="groupTitle">
        <form id="groupForm">
            <h2 id="groupTitle">Add group</h2>
            <label for="groupName">Group name</label>
            <input id="groupName" name="name" required maxlength="80">
            <div id="permissions"></div>
            <p id="groupError" class="error" role="alert"></p>
            <div class="actions"><button type="button" id="closeGroup">Cancel</button><button class="primary" id="saveGroup">Save group</button></div>
        </form>
    </dialog>
</section>
