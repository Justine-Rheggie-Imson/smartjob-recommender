</main>
    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 SmartJob Recommender System | Powered by Machine Learning</p>
            <p class="design-thinking">Built with Design Thinking Methodology</p>
        </div>
    </footer>
    <!-- Job Info Modal -->
    <div id="jobInfoModal" class="ui-modal job-info-modal" aria-hidden="true" role="dialog">
        <div class="ui-modal-content">
            <div class="ui-modal-body">
                <h3 id="jobInfoTitle"></h3>
                <p id="jobInfoCompany" class="text-muted"></p>
                <p id="jobInfoDescription"></p>
                <div class="job-meta">
                    <span id="jobInfoLocation"></span> · <span id="jobInfoSalary"></span> · <span id="jobInfoExperience"></span>
                </div>
                <div class="job-extra">
                    <div class="job-match"><strong>Match Score:</strong> <span id="jobInfoMatchScore"></span></div>
                    <div id="jobInfoMatchedSkills" class="matched-skills"><strong>Matched Skills:</strong> <span></span></div>
                    <div id="jobInfoMissingSkills" class="missing-skills"><strong>Missing Skills:</strong> <span></span></div>
                </div>
                <div id="jobInfoSkills" class="skill-tags-small"></div>
            </div>
            <div class="ui-modal-actions">
                <a href="profile.php" id="jobInfoAddSkills" class="btn btn-outline-primary">Add missing skills</a>
                <button id="jobInfoSaveBtn" class="btn btn-secondary"><i class="fas fa-bookmark"></i> Save</button>
                <button id="jobInfoClose" class="btn btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <!-- Saved Jobs Modal -->
    <div id="savedJobsModal" class="ui-modal saved-jobs-modal" aria-hidden="true" role="dialog">
        <div class="ui-modal-content">
            <div class="ui-modal-body">
                <h3>Saved Jobs</h3>
                <div id="savedJobsList"></div>
                <p id="noSavedJobs" class="text-muted">No saved jobs yet.</p>
            </div>
            <div class="ui-modal-actions">
                <button id="savedJobsClose" class="btn btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <!-- Global UI Modal (confirmation / processing) -->
    <div id="uiModal" class="ui-modal" aria-hidden="true" role="dialog" aria-labelledby="uiModalTitle">
        <div class="ui-modal-content">
            <div class="ui-modal-body">
                <div id="uiModalIcon" class="ui-modal-icon"></div>
                <h3 id="uiModalTitle">Working...</h3>
                <p id="uiModalMessage">Please wait while we process.</p>
            </div>
            <div class="ui-modal-actions">
                <button id="uiModalConfirm" class="btn btn-danger" style="display:none;margin-right:8px;">Confirm</button>
                <button id="uiModalClose" class="btn btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>