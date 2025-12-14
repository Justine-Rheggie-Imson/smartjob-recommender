function initMain() {
  const modal = document.getElementById("uiModal");
  const modalTitle = document.getElementById("uiModalTitle");
  const modalMessage = document.getElementById("uiModalMessage");
  const modalIcon = document.getElementById("uiModalIcon");
  const modalClose = document.getElementById("uiModalClose");
  const modalConfirm = document.getElementById("uiModalConfirm");
  let pendingConfirm = null;

  function showModal(type = "info", title = "", message = "", autoClose = 0) {
    if (!modal) return;
    modal.classList.remove("success", "error", "info");
    modal.classList.add(type);
    modalTitle.textContent =
      title ||
      (type === "success"
        ? "Success"
        : type === "error"
        ? "Error"
        : "Please wait");
    modalMessage.textContent = message || "";
    // set icon
    if (type === "success")
      modalIcon.innerHTML = '<i class="fas fa-check"></i>';
    else if (type === "error")
      modalIcon.innerHTML = '<i class="fas fa-times"></i>';
    else modalIcon.innerHTML = '<span class="spinner"></span>';

    modal.classList.add("open");
    modal.setAttribute("aria-hidden", "false");

    if (autoClose && autoClose > 0) {
      setTimeout(hideModal, autoClose);
    }
  }

  function hideModal() {
    if (!modal) return;
    modal.classList.remove("open");
    modal.setAttribute("aria-hidden", "true");
    if (modalConfirm) modalConfirm.style.display = "none";
    pendingConfirm = null;
  }

  if (modalClose) modalClose.addEventListener("click", hideModal);
  if (modalConfirm) {
    modalConfirm.addEventListener("click", function () {
      if (typeof pendingConfirm === "function") pendingConfirm();
      hideModal();
    });
  }

  // small toast helper
  function showToast(type = "info", text = "") {
    const containerSelector = ".toast-container";
    let container = document.querySelector(containerSelector);
    if (!container) {
      container = document.createElement("div");
      container.className = "toast-container";
      document.body.appendChild(container);
    }
    const t = document.createElement("div");
    t.className = "toast " + type;
    t.textContent = text;
    container.appendChild(t);
    setTimeout(() => {
      t.style.opacity = "0";
      t.style.transform = "translateX(10px)";
    }, 2600);
    setTimeout(() => {
      try {
        t.remove();
      } catch (e) {}
      if (!container.children.length) container.remove();
    }, 3000);
  }

  // Helper to post form via fetch and show modal based on returned HTML
  async function postForm(form, extraName, successMsgFallback) {
    const btn = form.querySelector('button[type="submit"]');
    const fd = new FormData(form);
    if (extraName) fd.append(extraName, "1");

    showModal(
      "info",
      "Processing...",
      "Please wait while we process your request."
    );

    try {
      const res = await fetch(window.location.pathname, {
        method: "POST",
        body: fd,
      });
      const html = await res.text();
      // parse response for alerts
      const tmp = document.createElement("div");
      tmp.innerHTML = html;
      const successAlert = tmp.querySelector(".alert-success");
      const errorAlert = tmp.querySelector(".alert-danger");

      if (successAlert) {
        const text = successAlert.textContent.trim();
        showToast("success", text || successMsgFallback || "Done");
        setTimeout(() => {
          window.location.reload();
        }, 900);
      } else if (errorAlert) {
        const text = errorAlert.textContent.trim();
        showModal("error", "Error", text || "Something went wrong");
      } else {
        // fallback
        showToast("success", successMsgFallback || "Operation completed");
        setTimeout(() => {
          window.location.reload();
        }, 900);
      }
    } catch (err) {
      console.error(err);
      showModal(
        "error",
        "Network Error",
        "Unable to reach the server. Please try again."
      );
    }
  }

  // Hook update profile form
  const updateForm = document.getElementById("updateProfileForm");
  if (updateForm) {
    updateForm.addEventListener("submit", function (e) {
      e.preventDefault();
      postForm(updateForm, "update_profile", "Profile updated successfully!");
    });
  }

  // Hook add skill form
  const addSkillForm = document.getElementById("addSkillForm");
  if (addSkillForm) {
    addSkillForm.addEventListener("submit", function (e) {
      e.preventDefault();
      const skillInput = document.getElementById("skill_name");
      if (skillInput && skillInput.value.trim() === "") {
        showModal("error", "Validation", "Please provide a skill name.");
        return;
      }
      // perform AJAX add to get JSON response and update DOM without reload
      const fd = new FormData(addSkillForm);
      fd.append("add_skill", "1");
      showModal("info", "Processing...", "Adding skill...");
      fetch(window.location.pathname, {
        method: "POST",
        headers: { "X-Requested-With": "XMLHttpRequest" },
        body: fd,
      })
        .then((r) => r.json())
        .then((json) => {
          if (json && json.success) {
            hideModal();
            showToast("success", json.message || "Skill added");
            // add the new skill to the skills list
            const skillsList = document.querySelector(".skills-list");
            if (skillsList && json.skill) {
              const div = document.createElement("div");
              div.className = "skill-item";
              div.innerHTML = `
                <div class="skill-info">
                  <span class="skill-name">${escapeHtml(
                    json.skill.skill_name
                  )}</span>
                  <div class="skill-progress">
                    <div class="skill-progress-bar" style="width: ${
                      json.skill.proficiency * 10
                    }%"></div>
                  </div>
                  <span class="skill-level">${json.skill.proficiency}/10</span>
                </div>
                <a href="?delete_skill=${
                  json.skill.id
                }" class="btn-delete" title="Remove skill">
                  <i class="fas fa-trash"></i>
                </a>
              `;
              // insert at top
              skillsList.insertBefore(div, skillsList.firstChild);
              // update skills count in header
              const header = document.querySelector(".profile-card h2");
              if (header) {
                const m = header.textContent.match(/\((\d+)\)/);
                if (m) {
                  const cur = parseInt(m[1], 10) || 0;
                  header.textContent = header.textContent.replace(
                    /\(\d+\)/,
                    "(" + (cur + 1) + ")"
                  );
                }
              }
              // reset form
              addSkillForm.reset();
              const profVal = document.getElementById("profValue");
              if (profVal) profVal.textContent = "5";
            }
          } else {
            hideModal();
            showModal(
              "error",
              "Error",
              (json && json.message) || "Unable to add skill"
            );
          }
        })
        .catch((err) => {
          console.error(err);
          hideModal();
          showModal("error", "Network Error", "Unable to reach the server.");
        });
    });
  }

  // Enhance quick-add buttons: fill input and highlight
  document.querySelectorAll(".quick-add-skill").forEach((btn) => {
    btn.addEventListener("click", function () {
      const input = document.getElementById("skill_name");
      if (input) {
        input.value = this.textContent.trim();
        input.focus();
        input.classList.add("pulse");
        setTimeout(() => input.classList.remove("pulse"), 600);
      }
    });
  });

  // intercept delete clicks and show confirm modal, perform AJAX removal
  document.addEventListener("click", function (e) {
    const del = e.target.closest && e.target.closest(".btn-delete");
    if (!del) return;
    e.preventDefault();
    const href = del.getAttribute("href");
    showModal("info", "Confirm", "Remove this skill?");
    if (modalConfirm) modalConfirm.style.display = "";
    pendingConfirm = function () {
      // perform AJAX GET to href (delete_skill param) and expect JSON
      fetch(href, { headers: { "X-Requested-With": "XMLHttpRequest" } })
        .then((r) => r.json())
        .then((json) => {
          if (json && json.success) {
            // remove the skill item DOM
            const item = del.closest(".skill-item");
            if (item) item.remove();
            // update skills count
            const header = document.querySelector(".profile-card h2");
            if (header) {
              const m = header.textContent.match(/\((\d+)\)/);
              if (m) {
                const cur = parseInt(m[1], 10) || 1;
                header.textContent = header.textContent.replace(
                  /\(\d+\)/,
                  "(" + Math.max(0, cur - 1) + ")"
                );
              }
            }
            showToast("success", json.message || "Skill removed");
          } else {
            showToast(
              "error",
              (json && json.message) || "Unable to remove skill"
            );
          }
        })
        .catch((err) => {
          console.error(err);
          showToast("error", "Network error");
        });
    };
  });

  // Job info modal and saved jobs handlers (server-side persistence)
  const savedNav = document.getElementById("savedNav");
  const savedCountEl = document.getElementById("savedCount");
  const jobInfoModal = document.getElementById("jobInfoModal");
  const jobInfoClose = document.getElementById("jobInfoClose");
  const jobInfoSaveBtn = document.getElementById("jobInfoSaveBtn");

  function openModal(el) {
    if (!el) return;
    el.classList.add("open");
    el.setAttribute("aria-hidden", "false");
  }

  function closeModal(el) {
    if (!el) return;
    el.classList.remove("open");
    el.setAttribute("aria-hidden", "true");
  }

  async function updateSavedCount() {
    if (!savedCountEl) return;
    try {
      const res = await fetch("saved_jobs.php?action=count");
      const json = await res.json();
      savedCountEl.textContent = json.count || 0;
    } catch (e) {
      console.error(e);
    }
  }

  // initial count
  updateSavedCount();

  // if a hash like #job-<id> is present, auto-open that job's info
  function openFromHash() {
    try {
      const h = window.location.hash || "";
      if (h.startsWith("#job-")) {
        const id = h.replace("#job-", "");
        const btn = document.querySelector("#job-" + id + " .btn-job-info");
        if (btn) {
          btn.click();
        }
      }
    } catch (e) {
      console.error(e);
    }
  }

  openFromHash();

  document.addEventListener("click", function (e) {
    const infoBtn = e.target.closest && e.target.closest(".btn-job-info");
    if (infoBtn) {
      const ds = infoBtn.dataset;
      const title = ds.title || "";
      const company = ds.company || "";
      const desc = ds.description || "";
      const location = ds.location || "";
      const salary = ds.salary || "";
      const exp = ds.experience || "";
      const skills = ds.skills || "";
      const matchScore = ds.matchScore || "";
      const matchedNamesStr = ds.matchedSkillNames || "";
      if (document.getElementById("jobInfoTitle"))
        document.getElementById("jobInfoTitle").textContent = title;
      if (document.getElementById("jobInfoCompany"))
        document.getElementById("jobInfoCompany").textContent = company;
      if (document.getElementById("jobInfoDescription"))
        document.getElementById("jobInfoDescription").textContent = desc;
      if (document.getElementById("jobInfoLocation"))
        document.getElementById("jobInfoLocation").textContent = location;
      if (document.getElementById("jobInfoSalary"))
        document.getElementById("jobInfoSalary").textContent = salary;
      if (document.getElementById("jobInfoExperience"))
        document.getElementById("jobInfoExperience").textContent = exp;
      // populate skills and mark matched/missing
      const skillsContainer = document.getElementById("jobInfoSkills");
      const matchScoreEl = document.getElementById("jobInfoMatchScore");
      const matchedEl = document.querySelector("#jobInfoMatchedSkills span");
      const missingEl = document.querySelector("#jobInfoMissingSkills span");

      const matchedNames = (matchedNamesStr || "")
        .split(",")
        .map((s) => s.trim().toLowerCase())
        .filter(Boolean);
      const skillsArr = (skills || "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean);

      if (matchScoreEl)
        matchScoreEl.textContent = matchScore ? matchScore + "%" : "N/A";
      if (matchedEl)
        matchedEl.textContent = matchedNames.length
          ? matchedNames.join(", ")
          : "None";

      const missing = skillsArr.filter(
        (s) => !matchedNames.includes(s.toLowerCase())
      );
      if (missingEl)
        missingEl.textContent = missing.length ? missing.join(", ") : "None";

      if (skillsContainer) {
        skillsContainer.innerHTML = "";
        skillsArr.forEach((s) => {
          const sp = document.createElement("span");
          sp.className = "skill-tag-small";
          if (matchedNames.includes(s.toLowerCase())) {
            sp.classList.add("matched");
            sp.innerHTML =
              '<i class="fas fa-check-circle"></i> ' + escapeHtml(s);
          } else {
            sp.textContent = s;
          }
          skillsContainer.appendChild(sp);
        });
      }
      jobInfoModal.dataset.jobId = ds.jobId || "";
      openModal(jobInfoModal);
      e.preventDefault();
      return;
    }

    const saveBtn = e.target.closest && e.target.closest(".btn-save-job");
    if (saveBtn) {
      const ds = saveBtn.dataset;
      const jobId = ds.jobId;
      if (!jobId) {
        showToast("error", "Invalid job id");
        return;
      }
      // call server to save
      fetch("saved_jobs.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: new URLSearchParams({ action: "save", job_id: jobId }),
      })
        .then((r) => r.json())
        .then((j) => {
          if (j.success) {
            showToast("success", j.message || "Job saved");
            updateSavedCount();
          } else {
            showToast("error", j.message || "Unable to save");
          }
        })
        .catch((err) => {
          console.error(err);
          showToast("error", "Network error");
        });
      e.preventDefault();
      return;
    }

    if (e.target.closest && e.target.closest("#savedNav")) {
      // go to saved jobs management page
      // allow normal navigation if href present
      return;
    }
  });

  if (jobInfoClose)
    jobInfoClose.addEventListener("click", function () {
      closeModal(jobInfoModal);
    });

  if (jobInfoSaveBtn)
    jobInfoSaveBtn.addEventListener("click", function () {
      const jobId = jobInfoModal.dataset.jobId;
      if (!jobId) {
        showToast("error", "Invalid job id");
        return;
      }
      fetch("saved_jobs.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: new URLSearchParams({ action: "save", job_id: jobId }),
      })
        .then((r) => r.json())
        .then((j) => {
          if (j.success) {
            showToast("success", j.message || "Job saved");
            updateSavedCount();
          } else {
            showToast("error", j.message || "Unable to save");
          }
        })
        .catch((err) => {
          console.error(err);
          showToast("error", "Network error");
        });
    });

  // Intercept saved job remove forms to animate removal and call server via AJAX
  document.addEventListener("submit", function (e) {
    const form = e.target;
    if (!form || !form.classList) return;
    if (!form.classList.contains("saved-remove-form")) return;
    e.preventDefault();
    const jobId =
      form.dataset.jobId ||
      (form.querySelector('input[name="job_id"]') || {}).value;
    if (!jobId) return;

    // Use UI modal confirmation (non-blocking) with animated confirm
    showModal("info", "Confirm", "Remove this saved job?");
    if (modalConfirm) modalConfirm.style.display = "";
    pendingConfirm = function () {
      fetch("saved_jobs.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-Requested-With": "XMLHttpRequest",
        },
        body: new URLSearchParams({ action: "remove", job_id: jobId }),
      })
        .then((r) => r.json())
        .then((json) => {
          if (json.success) {
            // animate removal
            const card = form.closest(".job-card");
            if (card) {
              card.classList.add("removing");
              setTimeout(() => {
                card.remove();
                // after removing, if there are no more saved cards on this page,
                // redirect to previous page (or page 1) to avoid empty page state
                const remaining = document.querySelectorAll(
                  ".saved-list .job-card"
                ).length;
                if (remaining === 0) {
                  try {
                    const params = new URLSearchParams(window.location.search);
                    const current =
                      parseInt(params.get("page") || "1", 10) || 1;
                    if (current > 1) {
                      window.location.href =
                        "saved_jobs.php?page=" + (current - 1);
                      return;
                    }
                  } catch (e) {
                    // ignore and fallthrough to reload
                  }
                  // fallback: reload to first page
                  window.location.href = "saved_jobs.php";
                }
              }, 350);
            }
            showToast("success", json.message || "Removed");
            updateSavedCount();
          } else {
            showToast("error", json.message || "Unable to remove");
          }
        })
        .catch((err) => {
          console.error(err);
          showToast("error", "Network error");
        });
    };
  });

  // saved jobs rendering is handled on server-side `saved_jobs.php`

  function escapeHtml(str) {
    return String(str).replace(/[&<>\"']/g, function (m) {
      return {
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;",
      }[m];
    });
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initMain);
} else {
  initMain();
}

/* small utility style injection for pulse; kept here as this JS file is simple */
(function () {
  const css =
    ".pulse{animation:pulse-anim .6s ease;}@keyframes pulse-anim{0%{transform:scale(1)}50%{transform:scale(1.03)}100%{transform:scale(1)}}";
  const s = document.createElement("style");
  s.appendChild(document.createTextNode(css));
  document.head.appendChild(s);
})();
