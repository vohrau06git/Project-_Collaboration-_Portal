// script.js - small JavaScript for the portal

// Ask confirmation before delete
function confirmDelete(message) {
    return confirm(message || "Are you sure you want to delete this?");
}

// Simple check that password and confirm password are same (register page)
function checkPasswords() {
    var p1 = document.getElementById("password").value;
    var p2 = document.getElementById("confirm_password").value;
    if (p1 != p2) {
        alert("Password and Confirm Password do not match!");
        return false;
    }
    return true;
}

// Select / unselect all checkboxes (AI page)
function toggleAll(source) {
    var boxes = document.getElementsByClassName("task-check");
    for (var i = 0; i < boxes.length; i++) {
        boxes[i].checked = source.checked;
    }
}
