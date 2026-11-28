<?php

namespace App\Services;

class QuizQuestionBank
{
    /**
     * Get questions for category, guaranteeing at least $count unique questions.
     */
    public static function getQuestions(string $category, int $count = 30, ?string $jobTitle = null): array
    {
        $normalized = strtolower(trim($category));
        $banks = self::allBanks();

        $matched = null;
        if (isset($banks[$normalized])) {
            $matched = $banks[$normalized];
        } else {
            // Check partial matches (e.g. "problem-solving" -> "problem solving")
            $cleanKey = str_replace(['-', '_'], ' ', $normalized);
            foreach ($banks as $key => $qList) {
                if ($key === $cleanKey || str_contains($cleanKey, $key) || str_contains($key, $cleanKey)) {
                    $matched = $qList;
                    break;
                }
            }
        }

        if (!$matched) {
            $matched = self::generateDynamicCategoryBank($category, max($count + 10, 35));
        }

        // If matched list has fewer than $count, append dynamic questions for the category
        if (count($matched) < $count) {
            $needed = $count - count($matched) + 5;
            $extra = self::generateDynamicCategoryBank($category, $needed);
            $matched = array_merge($matched, $extra);
        }

        // Randomize order for fresh pool distribution
        shuffle($matched);

        return $matched;
    }

    /**
     * Returns curated question banks with 30+ questions per category.
     */
    public static function allBanks(): array
    {
        return [
            'communication' => [
                [
                    'question_text' => 'A client is confused about a project update. What is the best first response?',
                    'options' => ['Send a short unclear reply', 'Explain clearly and confirm their understanding', 'Ignore until they ask again', 'Forward without context'],
                    'correct_answer' => 'Explain clearly and confirm their understanding',
                ],
                [
                    'question_text' => 'During a team meeting, two people speak at the same time. What should you do?',
                    'options' => ['Speak louder than both', 'Invite one person to finish, then the other', 'End the meeting', 'Stay silent for the rest of the meeting'],
                    'correct_answer' => 'Invite one person to finish, then the other',
                ],
                [
                    'question_text' => 'You need to share bad news about a delay. What is the most professional approach?',
                    'options' => ['Hide the delay', 'Blame another team', 'Explain the issue, impact, and next steps', 'Send only the new date'],
                    'correct_answer' => 'Explain the issue, impact, and next steps',
                ],
                [
                    'question_text' => 'A teammate misunderstands your message. What should you do?',
                    'options' => ['Repeat the same words', 'Clarify with simpler wording and examples', 'Stop discussing it', 'Assume they will understand later'],
                    'correct_answer' => 'Clarify with simpler wording and examples',
                ],
                [
                    'question_text' => 'What is the best way to communicate progress on assigned work?',
                    'options' => ['Wait until the deadline', 'Give brief, regular updates with blockers', 'Only message when everything is done', 'Send unrelated details'],
                    'correct_answer' => 'Give brief, regular updates with blockers',
                ],
                [
                    'question_text' => 'A recruiter asks about your experience. What answer is strongest?',
                    'options' => ['Give a vague answer', 'Share specific work, impact, and tools used', 'Say everything is in the resume', 'Avoid examples'],
                    'correct_answer' => 'Share specific work, impact, and tools used',
                ],
                [
                    'question_text' => 'When communicating technical blockers to non-technical stakeholders, what is the best approach?',
                    'options' => ['Translate technical terms into business impact and estimated resolution timelines', 'Forward raw error logs directly to management', 'Wait until the deadline has passed to explain the blockage', 'Avoid mentioning the issue until a complete fix is deployed'],
                    'correct_answer' => 'Translate technical terms into business impact and estimated resolution timelines',
                ],
                [
                    'question_text' => 'How should a professional handle constructive feedback on a pull request or project deliverable?',
                    'options' => ['Acknowledge the feedback, ask clarifying questions, and implement agreed improvements', 'Immediately reject all suggestions to protect personal pride', 'Ignore the comments and merge changes anyway', 'Escalate the discussion into an argument'],
                    'correct_answer' => 'Acknowledge the feedback, ask clarifying questions, and implement agreed improvements',
                ],
                [
                    'question_text' => 'How should you document a major architectural or workflow decision?',
                    'options' => ['Keep it in private notes', 'Write an Architecture Decision Record (ADR) or summary in shared docs', 'Only tell whoever is in the room', 'Leave no record to stay flexible'],
                    'correct_answer' => 'Write an Architecture Decision Record (ADR) or summary in shared docs',
                ],
                [
                    'question_text' => 'A client escalates an urgent issue via email late on a Friday afternoon. What is the best immediate step?',
                    'options' => ['Ignore it until Monday morning', 'Acknowledge receipt promptly, assess urgency, and communicate an expected update timeline', 'Forward to a colleague without context', 'Reply defensively that business hours have ended'],
                    'correct_answer' => 'Acknowledge receipt promptly, assess urgency, and communicate an expected update timeline',
                ],
                [
                    'question_text' => 'Your team relies on a deliverable from another squad that is running behind. How do you communicate this?',
                    'options' => ['Complain publicly in global channels', 'Reach out directly to understand their blocker and adjust shared timelines transparently', 'Wait silently until the deadline fails', 'Pretend the dependency does not exist'],
                    'correct_answer' => 'Reach out directly to understand their blocker and adjust shared timelines transparently',
                ],
                [
                    'question_text' => 'An unscheduled service degradation occurs. What is the priority for internal communication?',
                    'options' => ['Post an incident status update detailing impact, investigation status, and next check-in time', 'Mute all notifications until the fix is complete', 'Blame junior team members publicly', 'Delete customer tickets to reduce queue count'],
                    'correct_answer' => 'Post an incident status update detailing impact, investigation status, and next check-in time',
                ],
                [
                    'question_text' => 'When is asynchronous written communication preferred over a synchronous meeting?',
                    'options' => ['For status updates, documentation sharing, and routine requests requiring thoughtful review', 'Only when people want to avoid talking', 'For delicate emotional conflicts', 'Never, every update requires a video call'],
                    'correct_answer' => 'For status updates, documentation sharing, and routine requests requiring thoughtful review',
                ],
                [
                    'question_text' => 'A virtual meeting goes off-topic with side discussions. How should the meeting owner respond?',
                    'options' => ['End the call immediately without warning', 'Politely park the topic for an offline thread and steer the conversation back to the agenda', 'Allow the meeting to run 45 minutes over schedule', 'Leave the call quietly'],
                    'correct_answer' => 'Politely park the topic for an offline thread and steer the conversation back to the agenda',
                ],
                [
                    'question_text' => 'A product manager gives verbal instructions that contradict the written specifications. What should you do?',
                    'options' => ['Follow the verbal instruction without confirmation', 'Follow the old doc without saying anything', 'Send a quick written recap summarizing the conversation to align and update the spec', 'Do nothing and wait for failure'],
                    'correct_answer' => 'Send a quick written recap summarizing the conversation to align and update the spec',
                ],
                [
                    'question_text' => 'How can you ensure team members in different time zones stay informed on key decisions?',
                    'options' => ['Record meetings, publish concise written summaries, and request asynchronous sign-off', 'Require everyone to attend live meetings regardless of their local midnight hour', 'Share updates only in informal chats that expire', 'Expect remote colleagues to guess the decisions'],
                    'correct_answer' => 'Record meetings, publish concise written summaries, and request asynchronous sign-off',
                ],
                [
                    'question_text' => 'You disagree with a proposed direction in a sprint retrospective. How should you voice your perspective?',
                    'options' => ['State your concern objectively with data and suggest an alternative solution', 'Interrupt others angrily', 'Stay quiet and complain privately to teammates later', 'Mock the proposal in team chat'],
                    'correct_answer' => 'State your concern objectively with data and suggest an alternative solution',
                ],
                [
                    'question_text' => 'What is the clearest way to write a release note or changelog for end users?',
                    'options' => ['Paste raw git commit hashes', 'Highlight key benefits, new capabilities, and resolved issues in user-friendly language', 'Write a one-word summary: "Updates"', 'Use obscure internal abbreviations without definitions'],
                    'correct_answer' => 'Highlight key benefits, new capabilities, and resolved issues in user-friendly language',
                ],
                [
                    'question_text' => 'A team member has not responded to an important slack thread for 24 hours. What is the most effective follow-up?',
                    'options' => ['Send a gentle, direct follow-up clarifying the deadline and asking if they need support', 'Spam them with 10 question marks in public channels', 'Escalate immediately to HR', 'Delete their assigned ticket'],
                    'correct_answer' => 'Send a gentle, direct follow-up clarifying the deadline and asking if they need support',
                ],
                [
                    'question_text' => 'A stakeholder requests a major new feature mid-sprint. How do you respond?',
                    'options' => ['Say yes immediately and burn out your team', 'Reject it aggressively without listening', 'Explain current sprint commitments and offer to review it for the next sprint backlog', 'Ignore the request completely'],
                    'correct_answer' => 'Explain current sprint commitments and offer to review it for the next sprint backlog',
                ],
                [
                    'question_text' => 'How should you communicate constructive peer praise for a job well done?',
                    'options' => ['Acknowledge their specific contribution publicly in team shout-outs or reviews', 'Take credit for their work to management', 'Keep silent because it is just their job', 'Give insincere flattery with no context'],
                    'correct_answer' => 'Acknowledge their specific contribution publicly in team shout-outs or reviews',
                ],
                [
                    'question_text' => 'You discover an unconfirmed security issue. How should you communicate it?',
                    'options' => ['Post details on social media', 'Privately notify the security lead and follow responsible internal disclosure protocols', 'Wait until an external attacker discovers it', 'Send an all-company email to incite panic'],
                    'correct_answer' => 'Privately notify the security lead and follow responsible internal disclosure protocols',
                ],
                [
                    'question_text' => 'When presenting a demonstration to non-technical executive leadership, what should you focus on?',
                    'options' => ['Underlying database indexing algorithms', 'Business value, workflow efficiency, and user experience improvements', 'Listing every dependency in the package manager', 'Blaming competing vendors'],
                    'correct_answer' => 'Business value, workflow efficiency, and user experience improvements',
                ],
                [
                    'question_text' => 'A teammate appears confused about their daily deliverables. What is the best communication step?',
                    'options' => ['Ask them open-ended questions to check where the confusion lies and offer brief guidance', 'Point and laugh in standup', 'Ignore it and report them to senior management', 'Take over their computer without speaking'],
                    'correct_answer' => 'Ask them open-ended questions to check where the confusion lies and offer brief guidance',
                ],
                [
                    'question_text' => 'How should you establish healthy communication boundaries outside work hours?',
                    'options' => ['Never communicate work status at all', 'Set status indicators, schedule non-urgent messages, and communicate urgent escalation channels', 'Turn off your phone during working hours', 'Reply furiously to any notification received'],
                    'correct_answer' => 'Set status indicators, schedule non-urgent messages, and communicate urgent escalation channels',
                ],
                [
                    'question_text' => 'An email thread has expanded to over 20 messages without resolving the issue. What should you do?',
                    'options' => ['Reply-all with a complaint', 'Propose a quick 10-minute sync to reach consensus, then post the final summary back to the thread', 'Mute the thread forever', 'Forward it to everyone in the company directory'],
                    'correct_answer' => 'Propose a quick 10-minute sync to reach consensus, then post the final summary back to the thread',
                ],
                [
                    'question_text' => 'What is the best way to handle communication when onboarding a new client?',
                    'options' => ['Provide a clear welcome pack, schedule an kickoff call, and set shared expectations on communication channels', 'Send no information until they ask for help', 'Expect them to know internal company processes', 'Only communicate via SMS text messages'],
                    'correct_answer' => 'Provide a clear welcome pack, schedule an kickoff call, and set shared expectations on communication channels',
                ],
                [
                    'question_text' => 'How do you structure an effective daily standup update?',
                    'options' => ['Talk about your weekend for 15 minutes', 'Share what you completed yesterday, what you plan today, and any active blockers', 'Say "Nothing new" every day', 'Critique other members assignments'],
                    'correct_answer' => 'Share what you completed yesterday, what you plan today, and any active blockers',
                ],
                [
                    'question_text' => 'A client provides ambiguous feedback stating "I do not like the design". How should you follow up?',
                    'options' => ['Ask targeted questions to understand which specific aspects (layout, colors, workflow) fail their expectations', 'Scrap the entire project and resign', 'Ignore the comment and publish anyway', 'Tell them they have bad taste'],
                    'correct_answer' => 'Ask targeted questions to understand which specific aspects (layout, colors, workflow) fail their expectations',
                ],
                [
                    'question_text' => 'Why is active listening crucial during user research or client requirement gathering?',
                    'options' => ['It lets you plan what to say next while they talk', 'It allows you to understand real user pain points rather than assuming what they need', 'It avoids taking notes', 'It ensures meetings take twice as long'],
                    'correct_answer' => 'It allows you to understand real user pain points rather than assuming what they need',
                ],
                [
                    'question_text' => 'How should you deliver critical performance feedback to a direct report?',
                    'options' => ['In a private 1-on-1 meeting with specific examples, actionable guidance, and supportive coaching', 'In a group chat with the whole department', 'Through an anonymous survey', 'Never mention performance issues'],
                    'correct_answer' => 'In a private 1-on-1 meeting with specific examples, actionable guidance, and supportive coaching',
                ],
                [
                    'question_text' => 'A team member from another cultural background uses a direct communication style that feels blunt. How should you interpret this?',
                    'options' => ['Assume malice and file a formal complaint', 'Recognize cultural diversity in communication styles and focus on the objective content of their message', 'Respond with passive aggression', 'Refuse to work with them'],
                    'correct_answer' => 'Recognize cultural diversity in communication styles and focus on the objective content of their message',
                ],
                [
                    'question_text' => 'What is the role of empathy in technical customer support communication?',
                    'options' => ['Agreeing that the company software is terrible', 'Acknowledging the user frustration before guiding them patiently through the technical solution', 'Forwarding calls to other departments repeatedly', 'Using technical jargon to confuse the user'],
                    'correct_answer' => 'Acknowledging the user frustration before guiding them patiently through the technical solution',
                ],
                [
                    'question_text' => 'How should you communicate changes in team leadership or project governance?',
                    'options' => ['Through transparent, timely announcements outlining reporting lines, vision, and continuity plans', 'Through secretive hallway rumors', 'By locking out team accounts unexpectedly', 'By sending conflicting memos'],
                    'correct_answer' => 'Through transparent, timely announcements outlining reporting lines, vision, and continuity plans',
                ],
                [
                    'question_text' => 'Which communication habit best prevents misunderstandings in remote distributed work?',
                    'options' => ['Assuming everyone knows what you are thinking', 'Writing clear, self-contained documentation with explicit links, screenshots, and acceptance criteria', 'Relying exclusively on impromptu calls', 'Never asking for confirmation'],
                    'correct_answer' => 'Writing clear, self-contained documentation with explicit links, screenshots, and acceptance criteria',
                ],
            ],

            'teamwork' => [
                [
                    'question_text' => 'A teammate missed a deadline that affects your task. What should you do first?',
                    'options' => ['Complain to others', 'Help identify the blocker and realign the plan', 'Ignore the issue', 'Report without context'],
                    'correct_answer' => 'Help identify the blocker and realign the plan',
                ],
                [
                    'question_text' => 'Your team disagrees on an implementation approach. What is the best response?',
                    'options' => ['Force your idea', 'Compare options against project goals', 'Stop contributing', 'Delay the decision'],
                    'correct_answer' => 'Compare options against project goals',
                ],
                [
                    'question_text' => 'A new team member is struggling to understand the workflow. What should you do?',
                    'options' => ['Let them figure it out alone', 'Share context and guide them through the process', 'Avoid assigning tasks', 'Criticize their speed'],
                    'correct_answer' => 'Share context and guide them through the process',
                ],
                [
                    'question_text' => 'How should you handle shared work ownership?',
                    'options' => ['Only focus on your part', 'Keep the team updated and support handoffs', 'Avoid documentation', 'Make decisions secretly'],
                    'correct_answer' => 'Keep the team updated and support handoffs',
                ],
                [
                    'question_text' => 'A teammate gives feedback on your work. What is the best reaction?',
                    'options' => ['Reject it immediately', 'Listen, ask questions, and improve where useful', 'Stop sharing work', 'Argue personally'],
                    'correct_answer' => 'Listen, ask questions, and improve where useful',
                ],
                [
                    'question_text' => 'The team is overloaded near a deadline. What action helps most?',
                    'options' => ['Wait for someone else', 'Prioritize tasks and offer help where needed', 'Add unrelated tasks', 'Hide blockers'],
                    'correct_answer' => 'Prioritize tasks and offer help where needed',
                ],
                [
                    'question_text' => 'A colleague is out sick during an important project milestone. What is the most constructive response?',
                    'options' => ['Step in to review their work-in-progress and assist the team in maintaining momentum', 'Wait for them to return and blame the delay on their absence', 'Cancel the sprint completely', 'Complain about their absence to leadership'],
                    'correct_answer' => 'Step in to review their work-in-progress and assist the team in maintaining momentum',
                ],
                [
                    'question_text' => 'How can a team best celebrate the completion of a major initiative?',
                    'options' => ['Give credit exclusively to the project lead', 'Recognize cross-functional contributions and conduct a blameless retrospective', 'Immediately begin high-pressure work without acknowledgment', 'Exclude contractors and junior members'],
                    'correct_answer' => 'Recognize cross-functional contributions and conduct a blameless retrospective',
                ],
                [
                    'question_text' => 'Two developers have conflicting code formatting and style preferences. How should this be resolved?',
                    'options' => ['Argue on every pull request indefinitely', 'Agree on a shared automated linter / formatter config enforced by CI/CD', 'Whoever merges first wins', 'Stop reviewing each other code'],
                    'correct_answer' => 'Agree on a shared automated linter / formatter config enforced by CI/CD',
                ],
                [
                    'question_text' => 'What is the primary indicator of high psychological safety in a team?',
                    'options' => ['Team members openly ask questions, admit mistakes, and propose creative ideas without fear of humiliation', 'No one ever disagrees during meetings', 'The manager makes all decisions alone', 'All work is done in complete silence'],
                    'correct_answer' => 'Team members openly ask questions, admit mistakes, and propose creative ideas without fear of humiliation',
                ],
                [
                    'question_text' => 'A QA engineer discovers a critical bug right before deployment. How should development react?',
                    'options' => ['Blame QA for finding bugs late', 'Collaborate to verify severity, isolate root cause, and agree on a hotfix or rollback plan', 'Deploy anyway and hope users do not notice', 'Disable the failing test suite'],
                    'correct_answer' => 'Collaborate to verify severity, isolate root cause, and agree on a hotfix or rollback plan',
                ],
                [
                    'question_text' => 'What does collective code ownership mean in a high-performing engineering team?',
                    'options' => ['Anyone can deploy to production without review', 'Any team member can refactor, improve, and fix bugs in any part of the codebase following established guidelines', 'No one takes responsibility when code breaks', 'Only senior developers are allowed to edit files'],
                    'correct_answer' => 'Any team member can refactor, improve, and fix bugs in any part of the codebase following established guidelines',
                ],
                [
                    'question_text' => 'A junior colleague hesitates to speak during technical discussions. How should senior peers support them?',
                    'options' => ['Ignore them until they speak up', 'Directly and kindly invite their perspective on specific aspects they worked on', 'Assign them trivial tasks only', 'Answer questions on their behalf without asking'],
                    'correct_answer' => 'Directly and kindly invite their perspective on specific aspects they worked on',
                ],
                [
                    'question_text' => 'How should the team handle on-call rotation duties fairly?',
                    'options' => ['Leave on-call duty exclusively to the newest hire', 'Establish a transparent rotation schedule with compensated coverage and shared post-mortem reviews', 'Never log on-call incidents', 'Allow members to skip their shifts without notice'],
                    'correct_answer' => 'Establish a transparent rotation schedule with compensated coverage and shared post-mortem reviews',
                ],
                [
                    'question_text' => 'When pair programming, what is the responsibility of the "navigator" role?',
                    'options' => ['Browse social media while the driver codes', 'Think strategically about edge cases, design architecture, and observe potential oversights', 'Constantly grab the keyboard aggressively', 'Demand complete silence'],
                    'correct_answer' => 'Think strategically about edge cases, design architecture, and observe potential oversights',
                ],
                [
                    'question_text' => 'A cross-functional project involves design, product, and engineering. What prevents friction between disciplines?',
                    'options' => ['Working in silos and only meeting on release day', 'Early collaborative design reviews, mutual empathy, and clear Definition of Ready / Done', 'Engineering ignoring designer feedback', 'Designers writing production code without tests'],
                    'correct_answer' => 'Early collaborative design reviews, mutual empathy, and clear Definition of Ready / Done',
                ],
                [
                    'question_text' => 'What is the most effective approach to handling knowledge silos where only one person knows a legacy subsystem?',
                    'options' => ['Hope that person never resigns or takes a vacation', 'Schedule pair programming, tech talks, and comprehensive documentation to cross-train peers', 'Re-write the subsystem overnight in secret', 'Prohibit anyone else from touching the code'],
                    'correct_answer' => 'Schedule pair programming, tech talks, and comprehensive documentation to cross-train peers',
                ],
                [
                    'question_text' => 'A team member consistently dominates meeting conversations. How can the facilitator encourage balance?',
                    'options' => ['Mute their microphone without explanation', 'Acknowledge their point and explicitly invite thoughts from other attendees who have not spoken', 'End the meeting prematurely', 'Insult the dominating speaker'],
                    'correct_answer' => 'Acknowledge their point and explicitly invite thoughts from other attendees who have not spoken',
                ],
                [
                    'question_text' => 'During sprint planning, the team realizes the workload exceeds team velocity. What is the best team decision?',
                    'options' => ['Commit to everything and work 80 hours a week', 'Collaborate with the product manager to de-scope lower priority stories to maintain a sustainable pace', 'Cancel all testing to finish faster', 'Refuse to do any work in the sprint'],
                    'correct_answer' => 'Collaborate with the product manager to de-scope lower priority stories to maintain a sustainable pace',
                ],
                [
                    'question_text' => 'How should a team handle a situation where a teammate accidentally broke the shared staging environment?',
                    'options' => ['Name and shame them in the company Slack channel', 'Work collaboratively to revert the change, restore the environment, and implement guards to prevent recurrence', 'Leave staging broken for days as punishment', 'Prohibit that developer from writing code'],
                    'correct_answer' => 'Work collaboratively to revert the change, restore the environment, and implement guards to prevent recurrence',
                ],
                [
                    'question_text' => 'What is the role of empathy when reviewing a teammate pull request?',
                    'options' => ['Approving every PR without looking at the code', 'Providing actionable, respectful feedback explaining the "why" behind suggestions rather than harsh criticism', 'Nitpicking tiny inconsequential stylistic quirks', 'Rejecting changes without explanation'],
                    'correct_answer' => 'Providing actionable, respectful feedback explaining the "why" behind suggestions rather than harsh criticism',
                ],
                [
                    'question_text' => 'A team experiences repeated handoff delays between design and development. What is the best collaborative step?',
                    'options' => ['Conduct a joint working session to map out handoff bottlenecks and establish shared component specs', 'Demand that management fire the design team', 'Stop using design mockups entirely', 'Build whatever is easiest regardless of design'],
                    'correct_answer' => 'Conduct a joint working session to map out handoff bottlenecks and establish shared component specs',
                ],
                [
                    'question_text' => 'What should team members do when a project pivot changes the team immediate roadmap?',
                    'options' => ['Refuse to work on the new direction out of protest', 'Seek context on business reasons for the pivot and collaborate to reorganize backlog priorities', 'Complain about wasted previous effort indefinitely', 'Delete all previous repository branches'],
                    'correct_answer' => 'Seek context on business reasons for the pivot and collaborate to reorganize backlog priorities',
                ],
                [
                    'question_text' => 'How does a team effectively manage technical debt without jeopardizing feature delivery?',
                    'options' => ['Ignore technical debt until the system crashes permanently', 'Allocate a dedicated percentage of each sprint (e.g., 20%) to maintenance, refactoring, and stability', 'Only build features and never write tests', 'Spend 6 months with zero feature delivery'],
                    'correct_answer' => 'Allocate a dedicated percentage of each sprint (e.g., 20%) to maintenance, refactoring, and stability',
                ],
                [
                    'question_text' => 'A teammate offers to help you with a difficult task. How should you respond?',
                    'options' => ['Refuse defensively to prove you are a lone genius', 'Welcome their support, explain the current state, and collaborate on the solution', 'Hand them your entire workload and take a break', 'Criticize their ability before they start'],
                    'correct_answer' => 'Welcome their support, explain the current state, and collaborate on the solution',
                ],
                [
                    'question_text' => 'What behavior builds strong professional trust between team members?',
                    'options' => ['Consistently meeting commitments, transparent communication, and offering reliable peer support', 'Making promises you know you cannot keep', 'Keeping secrets about project risks', 'Taking credit for team achievements'],
                    'correct_answer' => 'Consistently meeting commitments, transparent communication, and offering reliable peer support',
                ],
                [
                    'question_text' => 'How should a team handle post-incident reviews (post-mortems)?',
                    'options' => ['Assign individual blame and deduct pay', 'Focus on systemic failures, timeline reconstruction, and concrete preventative action items', 'Sweep the incident under the rug', 'Delete all error logs'],
                    'correct_answer' => 'Focus on systemic failures, timeline reconstruction, and concrete preventative action items',
                ],
                [
                    'question_text' => 'When a consensus cannot be reached after a healthy debate, what should the team do?',
                    'options' => ['Disband the team and refuse to cooperate', 'Agree to "disagree and commit" behind the chosen path and support it fully', 'Sabotage the chosen solution to prove your point', 'Escalate to litigation'],
                    'correct_answer' => 'Agree to "disagree and commit" behind the chosen path and support it fully',
                ],
                [
                    'question_text' => 'How can remote team members maintain team cohesion and camaraderie?',
                    'options' => ['Never speak unless answering direct questions', 'Participate in informal check-ins, celebrate shared milestones, and communicate with transparency', 'Spam internal channels with non-work media during critical releases', 'Work odd hours without telling anyone'],
                    'correct_answer' => 'Participate in informal check-ins, celebrate shared milestones, and communicate with transparency',
                ],
                [
                    'question_text' => 'What is the impact of excessive individualism on software project outcomes?',
                    'options' => ['It leads to silos, unmaintainable code, and fragile single points of failure', 'It guarantees faster bug-free delivery', 'It eliminates the need for testing', 'It improves team morale dramatically'],
                    'correct_answer' => 'It leads to silos, unmaintainable code, and fragile single points of failure',
                ],
                [
                    'question_text' => 'A teammate provides a solution that is simpler than your complex proposal. What should you do?',
                    'options' => ['Appreciate the simplicity, evaluate its effectiveness, and champion the cleaner solution', 'Insist on your complex solution out of ego', 'Refuse to review their proposal', 'Complain that they did not respect your effort'],
                    'correct_answer' => 'Appreciate the simplicity, evaluate its effectiveness, and champion the cleaner solution',
                ],
                [
                    'question_text' => 'How should team members handle differing levels of seniority in discussions?',
                    'options' => ['Senior members opinions are automatically right and cannot be challenged', 'Ideas are evaluated based on merit and evidence, while respecting seniors experience and juniors fresh perspectives', 'Junior members should never be allowed to propose architecture', 'Ignore all senior guidance'],
                    'correct_answer' => 'Ideas are evaluated based on merit and evidence, while respecting seniors experience and juniors fresh perspectives',
                ],
                [
                    'question_text' => 'What is the primary benefit of cross-functional agile squads?',
                    'options' => ['It allows team members to blame other departments easily', 'It minimizes handoff delays by keeping all needed skills (design, backend, frontend, qa) within one autonomous team', 'It eliminates all company management', 'It prevents teams from releasing software'],
                    'correct_answer' => 'It minimizes handoff delays by keeping all needed skills (design, backend, frontend, qa) within one autonomous team',
                ],
                [
                    'question_text' => 'A team member shares that they are feeling overwhelmed by recent workloads. How should the team respond?',
                    'options' => ['Tell them everyone is stressed and to deal with it', 'Listen with empathy, redistribute non-urgent tasks, and work with leadership to adjust capacity', 'Assign them more urgent tickets', 'Ignore their comment completely'],
                    'correct_answer' => 'Listen with empathy, redistribute non-urgent tasks, and work with leadership to adjust capacity',
                ],
                [
                    'question_text' => 'Why are clear team conventions and contributing guides essential?',
                    'options' => ['They create needless bureaucratic hurdles', 'They reduce cognitive overhead and ensure consistent quality, architecture, and onboarding across all contributors', 'They prevent anyone from contributing code', 'They replace the need for automated testing'],
                    'correct_answer' => 'They reduce cognitive overhead and ensure consistent quality, architecture, and onboarding across all contributors',
                ],
            ],

            'problem solving' => [
                [
                    'question_text' => 'You find a bug but do not know the cause yet. What is the best first step?',
                    'options' => ['Change random code', 'Reproduce the issue and isolate the failing area', 'Ignore it', 'Delete related files'],
                    'correct_answer' => 'Reproduce the issue and isolate the failing area',
                ],
                [
                    'question_text' => 'A solution works but creates a new risk. What should you do?',
                    'options' => ['Ship it without review', 'Document the risk and compare safer options', 'Hide the risk', 'Stop all work'],
                    'correct_answer' => 'Document the risk and compare safer options',
                ],
                [
                    'question_text' => 'You have limited time and multiple issues. How should you decide what to fix first?',
                    'options' => ['Pick randomly', 'Prioritize by impact and urgency', 'Fix the easiest only', 'Wait for all issues to grow'],
                    'correct_answer' => 'Prioritize by impact and urgency',
                ],
                [
                    'question_text' => 'A user reports that a feature is slow. What should you do before changing code?',
                    'options' => ['Guess the problem', 'Measure where time is being spent', 'Remove the feature', 'Ignore the report'],
                    'correct_answer' => 'Measure where time is being spent',
                ],
                [
                    'question_text' => 'Your first solution fails. What is the strongest next step?',
                    'options' => ['Give up', 'Review evidence and test another hypothesis', 'Blame the tools', 'Hide the failure'],
                    'correct_answer' => 'Review evidence and test another hypothesis',
                ],
                [
                    'question_text' => 'A requirement is unclear. What should you do?',
                    'options' => ['Build whatever you want', 'Ask clarifying questions and confirm assumptions', 'Delay without updates', 'Ignore the requirement'],
                    'correct_answer' => 'Ask clarifying questions and confirm assumptions',
                ],
                [
                    'question_text' => 'What is the primary rationale for decoupling microservices via asynchronous message queues?',
                    'options' => ['To achieve fault isolation and buffer intermittent traffic surges without blocking client requests', 'To make the codebase twice as large and complex', 'To ensure that if one service fails, all other services immediately crash', 'To avoid using database transactions completely'],
                    'correct_answer' => 'To achieve fault isolation and buffer intermittent traffic surges without blocking client requests',
                ],
                [
                    'question_text' => 'A production database CPU spikes to 100%. What is the most disciplined triage step?',
                    'options' => ['Restart the database immediately without looking at logs', 'Inspect active long-running queries, connection pool saturation, and slow query logs to identify the culprit', 'Delete all database indexes', 'Increase client request timeout to 10 minutes'],
                    'correct_answer' => 'Inspect active long-running queries, connection pool saturation, and slow query logs to identify the culprit',
                ],
                [
                    'question_text' => 'When resolving an intermittent (flaky) bug that only occurs under load, what is the best diagnostic method?',
                    'options' => ['Dismiss it because it cannot be reproduced locally', 'Add structured contextual logging, inspect distributed traces, and simulate concurrent load in a test harness', 'Deploy random trial-and-error commits directly to production', 'Reboot the cloud server every hour'],
                    'correct_answer' => 'Add structured contextual logging, inspect distributed traces, and simulate concurrent load in a test harness',
                ],
                [
                    'question_text' => 'How does the "5 Whys" root-cause analysis technique prevent recurring incidents?',
                    'options' => ['It interrogates five different people until someone admits fault', 'It iteratively drills down past superficial symptoms to identify underlying systemic flaws', 'It restricts investigation meetings to five minutes', 'It creates five duplicate bug tickets'],
                    'correct_answer' => 'It iteratively drills down past superficial symptoms to identify underlying systemic flaws',
                ],
                [
                    'question_text' => 'A third-party payment gateway experiences downtime. How should the application handle this?',
                    'options' => ['Crash the entire website with an unhandled 500 error', 'Implement circuit-breaker patterns, queue pending payments, and display an informative user-friendly fallback state', 'Retry failed requests in an infinite blocking loop', 'Silently mark payments as complete without verifying funds'],
                    'correct_answer' => 'Implement circuit-breaker patterns, queue pending payments, and display an informative user-friendly fallback state',
                ],
                [
                    'question_text' => 'You detect a memory leak in a long-running background worker process. How should you investigate?',
                    'options' => ['Profile heap snapshots over time to inspect object retention paths and unclosed connections', 'Increase server RAM infinitely without investigation', 'Kill the worker process every 30 seconds', 'Disable all background processing'],
                    'correct_answer' => 'Profile heap snapshots over time to inspect object retention paths and unclosed connections',
                ],
                [
                    'question_text' => 'When evaluating whether to build an internal tool or buy a SaaS solution, what factor is primary?',
                    'options' => ['Whether the engineering team feels like writing code this week', 'Total cost of ownership, alignment with core business competency, maintenance burden, and security compliance', 'Choosing whichever solution has the flashiest logo', 'Always building from scratch regardless of cost'],
                    'correct_answer' => 'Total cost of ownership, alignment with core business competency, maintenance burden, and security compliance',
                ],
                [
                    'question_text' => 'An API endpoint experiences frequent timeout errors due to heavy joins. What is a sound remediation strategy?',
                    'options' => ['Delete half the database records', 'Analyze query execution plans, optimize indexes, introduce read replicas or caching where appropriate', 'Hide the endpoint from the documentation', 'Instruct clients to stop making API requests'],
                    'correct_answer' => 'Analyze query execution plans, optimize indexes, introduce read replicas or caching where appropriate',
                ],
                [
                    'question_text' => 'What is the risk of applying a quick "monkey patch" directly on a production server?',
                    'options' => ['It leads to environment drift, untracked changes, and regressions on the next automated deployment', 'It is the recommended industry best practice', 'It improves test coverage automatically', 'There is zero risk in monkey patching'],
                    'correct_answer' => 'It leads to environment drift, untracked changes, and regressions on the next automated deployment',
                ],
                [
                    'question_text' => 'A critical feature deployment introduces regressions in unrelated modules. What is the safest immediate action?',
                    'options' => ['Spend 6 hours debugging live in production while users suffer', 'Execute a safe rollback to the previous stable release, then investigate in a staging environment', 'Delete the error monitoring alerts', 'Blame end users for using the system incorrectly'],
                    'correct_answer' => 'Execute a safe rollback to the previous stable release, then investigate in a staging environment',
                ],
                [
                    'question_text' => 'How should you design an automated job so it can safely retry upon transient network failure?',
                    'options' => ['Ensure operations are idempotent and use exponential backoff with jitter', 'Execute destructive operations unconditionally on every retry', 'Never retry under any circumstance', 'Spam 1,000 requests per second until it succeeds'],
                    'correct_answer' => 'Ensure operations are idempotent and use exponential backoff with jitter',
                ],
                [
                    'question_text' => 'A cache layer returns stale data leading to inconsistent inventory counts. How should this be resolved?',
                    'options' => ['Never use caching for any data ever again', 'Implement precise event-driven cache invalidation or write-through caching with proper TTLs', 'Restart the cache server manually every 5 minutes', 'Ignore inventory inaccuracies'],
                    'correct_answer' => 'Implement precise event-driven cache invalidation or write-through caching with proper TTLs',
                ],
                [
                    'question_text' => 'You need to refactor a complex legacy module with zero existing test coverage. What is the safest first step?',
                    'options' => ['Delete the entire module and rewrite from memory', 'Write comprehensive characterization / integration tests to capture existing behavior before modifying logic', 'Refactor without testing and test directly in production', 'Refuse to work on the project'],
                    'correct_answer' => 'Write comprehensive characterization / integration tests to capture existing behavior before modifying logic',
                ],
                [
                    'question_text' => 'What is the primary benefit of canary deployments in minimizing release risk?',
                    'options' => ['Releasing software to a tiny percentage of live traffic to observe telemetry and detect anomalies before full rollout', 'Eliminating the need to write unit tests', 'Speeding up git push operations', 'Allowing developers to bypass code review'],
                    'correct_answer' => 'Releasing software to a tiny percentage of live traffic to observe telemetry and detect anomalies before full rollout',
                ],
                [
                    'question_text' => 'A background queue has millions of backed-up jobs causing memory saturation. How should you resolve this?',
                    'options' => ['Delete the database table holding customer records', 'Scale worker consumers, identify poisoned messages in a dead-letter queue, and optimize worker processing batch size', 'Shut down the servers completely', 'Ignore the queue'],
                    'correct_answer' => 'Scale worker consumers, identify poisoned messages in a dead-letter queue, and optimize worker processing batch size',
                ],
                [
                    'question_text' => 'Two microservices require data consistency across a distributed transaction. What design pattern is suitable?',
                    'options' => ['Saga pattern (orchestrated or choreographed) with compensating transactions', 'Ignoring data inconsistencies completely', 'Locking all global database tables across both services simultaneously', 'Sharing a single local file on disk'],
                    'correct_answer' => 'Saga pattern (orchestrated or choreographed) with compensating transactions',
                ],
                [
                    'question_text' => 'How should you mitigate the risk of a third-party dependency suddenly being deprecated or abandoned?',
                    'options' => ['Wrap the external dependency behind an internal adapter interface to isolate lock-in', 'Never use any open source libraries', 'Copy all external code into one single file', 'Ignore security patches on abandoned packages'],
                    'correct_answer' => 'Wrap the external dependency behind an internal adapter interface to isolate lock-in',
                ],
                [
                    'question_text' => 'An automated test suite takes 45 minutes to run, slowing down CI/CD pipelines. How do you optimize it?',
                    'options' => ['Delete all unit and integration tests', 'Parallelize test execution, isolate slow external network calls with mocks, and optimize database teardowns', 'Only run tests once a month', 'Disable CI/CD checks on pull requests'],
                    'correct_answer' => 'Parallelize test execution, isolate slow external network calls with mocks, and optimize database teardowns',
                ],
                [
                    'question_text' => 'A web service experiences severe traffic spikes on black friday. What architecture pattern buffers backend load?',
                    'options' => ['Serving static assets via CDN, autoscaling web workers, and caching read-heavy endpoints via Redis', 'Turning off the web server during peak hours', 'Hardcoding all responses in HTML', 'Allowing unauthenticated users to modify settings'],
                    'correct_answer' => 'Serving static assets via CDN, autoscaling web workers, and caching read-heavy endpoints via Redis',
                ],
                [
                    'question_text' => 'When debugging an issue reported by a single user that cannot be reproduced, what data helps most?',
                    'options' => ['The user exact user-agent, session ID, client-side console logs, and backend correlation IDs', 'Guessing what the user did wrong', 'Telling the user to buy a new computer', 'Closing the ticket as invalid without investigation'],
                    'correct_answer' => 'The user exact user-agent, session ID, client-side console logs, and backend correlation IDs',
                ],
                [
                    'question_text' => 'A database table with 50 million records needs a new column added with a default value. How do you prevent table locks?',
                    'options' => ['Run an unindexed lock on the master table during peak business hours', 'Use zero-downtime migration tools (e.g., pt-online-schema-change or non-blocking DDL)', 'Delete all historical data first', 'Shut down the business for the weekend'],
                    'correct_answer' => 'Use zero-downtime migration tools (e.g., pt-online-schema-change or non-blocking DDL)',
                ],
                [
                    'question_text' => 'How do you prevent race conditions when two concurrent requests update the same user balance?',
                    'options' => ['Use database transactions with pessimistic locking (SELECT FOR UPDATE) or atomic increments', 'Rely on client-side state checks', 'Ignore concurrency and let the last write win', 'Delay responses by 10 seconds'],
                    'correct_answer' => 'Use database transactions with pessimistic locking (SELECT FOR UPDATE) or atomic increments',
                ],
                [
                    'question_text' => 'What is the primary indicator of a healthy engineering troubleshooting culture?',
                    'options' => ['Focus on root causes, blameless reviews, automated prevention, and systemic learning', 'Punishing whoever caused the most recent outage', 'Hiding failures from executive leadership', 'Never changing existing code'],
                    'correct_answer' => 'Focus on root causes, blameless reviews, automated prevention, and systemic learning',
                ],
                [
                    'question_text' => 'A feature requirement violates user privacy regulations (e.g., GDPR). What is your professional duty?',
                    'options' => ['Implement it anyway without saying anything', 'Flag the compliance violation to product and legal stakeholders and propose privacy-preserving alternatives', 'Delete the company database', 'Post confidential company documents online'],
                    'correct_answer' => 'Flag the compliance violation to product and legal stakeholders and propose privacy-preserving alternatives',
                ],
                [
                    'question_text' => 'How do you identify whether an application bottleneck is CPU-bound or I/O-bound?',
                    'options' => ['Use system profilers and monitoring metrics to analyze CPU utilization versus wait times for disk/network/db queries', 'Guess based on how hot the laptop feels', 'Assume every problem is a network issue', 'Restart the server repeatedly'],
                    'correct_answer' => 'Use system profilers and monitoring metrics to analyze CPU utilization versus wait times for disk/network/db queries',
                ],
                [
                    'question_text' => 'When resolving an urgent production bug under pressure, what practice maintains code quality?',
                    'options' => ['Writing the minimal safe fix, adding an automated regression test, and submitting for rapid peer review', 'Bypassing all peer review and pushing unreviewed binary files', 'Modifying random database records via live CLI', 'Disabling error logs so the alert goes away'],
                    'correct_answer' => 'Writing the minimal safe fix, adding an automated regression test, and submitting for rapid peer review',
                ],
                [
                    'question_text' => 'What is the benefit of defining clear SLOs (Service Level Objectives) and SLAs?',
                    'options' => ['They provide objective, shared benchmarks for system reliability and guide prioritization between new features and tech debt', 'They exist solely for marketing brochures', 'They prevent developers from fixing bugs', 'They replace all project management'],
                    'correct_answer' => 'They provide objective, shared benchmarks for system reliability and guide prioritization between new features and tech debt',
                ],
                [
                    'question_text' => 'A team member proposes migrating an entire application to a brand-new framework with zero testing. How do you evaluate this?',
                    'options' => ['Accept immediately because new tech is always better', 'Evaluate migration risks, team familiarity, community stability, business ROI, and propose a low-risk proof of concept first', 'Mock the proposal publicly', 'Ignore their proposal entirely'],
                    'correct_answer' => 'Evaluate migration risks, team familiarity, community stability, business ROI, and propose a low-risk proof of concept first',
                ],
                [
                    'question_text' => 'How should you approach resolving technical debt that slows down development velocity?',
                    'options' => ['Quantify the time lost to friction, present business impact to product management, and incrementally pay down debt during regular sprints', 'Complain constantly without proposing actionable plans', 'Stop delivering all features until every line of code is rewritten', 'Accept that software must always be slow and broken'],
                    'correct_answer' => 'Quantify the time lost to friction, present business impact to product management, and incrementally pay down debt during regular sprints',
                ],
            ],

            'leadership' => [
                [
                    'question_text' => 'Your team is blocked and waiting for direction. What should a leader do first?',
                    'options' => ['Assign blame', 'Clarify priorities and unblock the next step', 'Cancel the project', 'Avoid responsibility'],
                    'correct_answer' => 'Clarify priorities and unblock the next step',
                ],
                [
                    'question_text' => 'A team member makes a mistake. What is the best leadership response?',
                    'options' => ['Publicly shame them', 'Address the issue respectfully and focus on learning', 'Ignore quality', 'Remove all their work'],
                    'correct_answer' => 'Address the issue respectfully and focus on learning',
                ],
                [
                    'question_text' => 'How should a leader handle conflicting priorities?',
                    'options' => ['Say yes to everything', 'Align stakeholders on tradeoffs and decisions', 'Hide the conflict', 'Choose the loudest request'],
                    'correct_answer' => 'Align stakeholders on tradeoffs and decisions',
                ],
                [
                    'question_text' => 'A teammate is doing excellent work. What should a leader do?',
                    'options' => ['Ignore it', 'Recognize the contribution and encourage growth', 'Take credit', 'Give unrelated criticism'],
                    'correct_answer' => 'Recognize the contribution and encourage growth',
                ],
                [
                    'question_text' => 'A project is slipping behind schedule. What is the best leadership action?',
                    'options' => ['Hide the delay', 'Reassess scope, communicate early, and adjust plan', 'Push people without context', 'Cancel updates'],
                    'correct_answer' => 'Reassess scope, communicate early, and adjust plan',
                ],
                [
                    'question_text' => 'What helps a team trust a leader?',
                    'options' => ['Unclear expectations', 'Consistent decisions and transparent communication', 'Avoiding feedback', 'Changing priorities secretly'],
                    'correct_answer' => 'Consistent decisions and transparent communication',
                ],
                [
                    'question_text' => 'How should a technical leader delegate critical responsibilities to junior or mid-level engineers?',
                    'options' => ['Micromanage every single keystroke', 'Provide clear success criteria, context, and support while empowering them with autonomy to execute', 'Abandon them completely with zero guidance', 'Only assign menial administrative work'],
                    'correct_answer' => 'Provide clear success criteria, context, and support while empowering them with autonomy to execute',
                ],
                [
                    'question_text' => 'When a team member experiences burnout, what is the most supportive leadership intervention?',
                    'options' => ['Assign them additional weekend tasks', 'Engage in an empathetic 1-on-1, adjust workloads, encourage time off, and realign expectations', 'Threaten them with termination', 'Ignore their well-being'],
                    'correct_answer' => 'Engage in an empathetic 1-on-1, adjust workloads, encourage time off, and realign expectations',
                ],
                [
                    'question_text' => 'How does a servant leader approach team impediments?',
                    'options' => ['Demands the team work harder', 'Actively removes organizational blockers, shields team from external distraction, and provides needed resources', 'Blames cross-functional partners', 'Avoids attending planning sessions'],
                    'correct_answer' => 'Actively removes organizational blockers, shields team from external distraction, and provides needed resources',
                ],
                [
                    'question_text' => 'What is the role of 1-on-1 meetings between a manager and their direct report?',
                    'options' => ['Status updates on Jira tickets only', 'A dedicated space for career growth, two-way feedback, coaching, and understanding interpersonal challenges', 'A disciplinary session to criticize employees', 'Canceling them every week to save time'],
                    'correct_answer' => 'A dedicated space for career growth, two-way feedback, coaching, and understanding interpersonal challenges',
                ],
                [
                    'question_text' => 'Two senior engineers have an ongoing interpersonal conflict hurting team morale. How should the leader step in?',
                    'options' => ['Ignore it and hope they resolve it themselves', 'Facilitate a private structured mediation focusing on shared project goals, mutual respect, and professional behavior', 'Fire both engineers immediately', 'Take sides publicly in team meetings'],
                    'correct_answer' => 'Facilitate a private structured mediation focusing on shared project goals, mutual respect, and professional behavior',
                ],
                [
                    'question_text' => 'A stakeholder pressures a team lead to cut security testing to meet an arbitrary date. How should the lead respond?',
                    'options' => ['Comply silently and bypass security tests', 'Clearly articulate the legal, reputational, and financial risks of security compromises and negotiate scope reductions instead', 'Resign immediately without explanation', 'Mock the stakeholder in team chat'],
                    'correct_answer' => 'Clearly articulate the legal, reputational, and financial risks of security compromises and negotiate scope reductions instead',
                ],
                [
                    'question_text' => 'How does an effective leader foster innovation within an engineering organization?',
                    'options' => ['Penalize any experiment that does not immediately produce revenue', 'Allocate dedicated innovation time (hackathons, research spikes), reward calculated risks, and embrace learning from failures', 'Dictate every technical decision top-down', 'Prohibit the use of new tools'],
                    'correct_answer' => 'Allocate dedicated innovation time (hackathons, research spikes), reward calculated risks, and embrace learning from failures',
                ],
                [
                    'question_text' => 'What is the most effective way to communicate a significant company restructuring to the team?',
                    'options' => ['Send a vague one-sentence message at 5 PM on a Friday', 'Host a transparent team meeting outlining the strategic context, impact on roles, continuity plans, and welcoming open Q&A', 'Allow rumors to spread for weeks before speaking', 'Refuse to answer any employee questions'],
                    'correct_answer' => 'Host a transparent team meeting outlining the strategic context, impact on roles, continuity plans, and welcoming open Q&A',
                ],
                [
                    'question_text' => 'How should a leader handle underperformance from a team member?',
                    'options' => ['Fire them without prior feedback or documentation', 'Set clear, measurable expectations, provide coaching, establish a supportive improvement timeline, and monitor progress objectively', 'Complain about them to other teammates', 'Reduce their salary without explanation'],
                    'correct_answer' => 'Set clear, measurable expectations, provide coaching, establish a supportive improvement timeline, and monitor progress objectively',
                ],
                [
                    'question_text' => 'What is the difference between leadership and micromanagement?',
                    'options' => ['Leadership sets clear direction, vision, and empowers people; micromanagement controls trivial details and stifles autonomy', 'Leadership means doing all the work yourself', 'Micromanagement is required for high performance', 'There is no difference between the two'],
                    'correct_answer' => 'Leadership sets clear direction, vision, and empowers people; micromanagement controls trivial details and stifles autonomy',
                ],
                [
                    'question_text' => 'How should a team leader handle credit when the team achieves an exceptional milestone?',
                    'options' => ['Take sole credit in front of executives', 'Highlight specific team contributions and ensure team members receive visibility, bonuses, and praise', 'Keep the achievement quiet', 'Credit external vendors instead'],
                    'correct_answer' => 'Highlight specific team contributions and ensure team members receive visibility, bonuses, and praise',
                ],
                [
                    'question_text' => 'When making an unpopular but necessary technical or organizational decision, what should a leader do?',
                    'options' => ['Blame someone else for the decision', 'Transparently explain the business rationale, trade-offs evaluated, and how the team will navigate the transition together', 'Make the change secretly without announcement', 'Threaten anyone who asks questions'],
                    'correct_answer' => 'Transparently explain the business rationale, trade-offs evaluated, and how the team will navigate the transition together',
                ],
                [
                    'question_text' => 'How can a leader encourage diversity of thought and inclusion within technical design reviews?',
                    'options' => ['Only listen to the most senior engineer', 'Actively solicit feedback from different backgrounds, junior members, and cross-functional partners', 'Limit meetings to people with identical views', 'Dismiss non-conforming opinions'],
                    'correct_answer' => 'Actively solicit feedback from different backgrounds, junior members, and cross-functional partners',
                ],
                [
                    'question_text' => 'What is an essential habit for a technical leader continuous personal growth?',
                    'options' => ['Assuming you already know everything', 'Seeking upward feedback from your team, staying engaged with technical developments, and practicing active listening', 'Refusing to read industry literature', 'Avoiding peer networks'],
                    'correct_answer' => 'Seeking upward feedback from your team, staying engaged with technical developments, and practicing active listening',
                ],
                [
                    'question_text' => 'How should a leader protect their team from scope creep and external disruptions?',
                    'options' => ['Accept every incoming request from all departments', 'Act as an organizational filter, funneling requests through structured backlog grooming and product roadmaps', 'Ignore all company stakeholders completely', 'Instruct the team to build unapproved features secretly'],
                    'correct_answer' => 'Act as an organizational filter, funneling requests through structured backlog grooming and product roadmaps',
                ],
                [
                    'question_text' => 'What is the hallmark of high emotional intelligence (EQ) in technical leadership?',
                    'options' => ['Self-awareness, empathy for team struggles, composure under pressure, and adept relationship management', 'Ignoring human emotion and treating engineers like code compilers', 'Shouting to establish dominance', 'Changing moods unpredictably'],
                    'correct_answer' => 'Self-awareness, empathy for team struggles, composure under pressure, and adept relationship management',
                ],
                [
                    'question_text' => 'How does a leader cultivate career advancement opportunities for their engineers?',
                    'options' => ['Keeping high performers trapped in the same role forever so velocity stays high', 'Identifying stretch assignments, supporting training certifications, and advocating for promotions during calibration', 'Discouraging employees from learning new skills', 'Only promoting personal friends'],
                    'correct_answer' => 'Identifying stretch assignments, supporting training certifications, and advocating for promotions during calibration',
                ],
                [
                    'question_text' => 'When an unexpected crisis occurs (e.g. major data outage), what tone should a leader set?',
                    'options' => ['Panic, urgency, and frantic blaming', 'Calm, methodical, structured communication, focused on triage, safety, and continuous updates', 'Denying that anything is wrong', 'Leaving the office until the crisis blows over'],
                    'correct_answer' => 'Calm, methodical, structured communication, focused on triage, safety, and continuous updates',
                ],
                [
                    'question_text' => 'Why is psychological safety the foundational prerequisite for high-performing engineering teams?',
                    'options' => ['It enables fearless experimentation, rapid vulnerability disclosure, and prevents cover-ups of critical defects', 'It allows team members to avoid doing any work', 'It guarantees that no software will ever have bugs', 'It removes the need for managers'],
                    'correct_answer' => 'It enables fearless experimentation, rapid vulnerability disclosure, and prevents cover-ups of critical defects',
                ],
                [
                    'question_text' => 'How should a leader navigate a situation where their own recommendation turned out to be wrong?',
                    'options' => ['Falsify documents to pretend they recommended the opposite', 'Transparently acknowledge the error, take accountability, analyze the learnings, and adjust the direction with the team', 'Blame a junior engineer', 'Refuse to change course out of pride'],
                    'correct_answer' => 'Transparently acknowledge the error, take accountability, analyze the learnings, and adjust the direction with the team',
                ],
                [
                    'question_text' => 'What is the best way to handle goal-setting for an engineering squad (e.g. OKRs)?',
                    'options' => ['Top-down decrees with impossible deadlines', 'Collaborative definition of ambitious, measurable key results aligned with company strategy and team capabilities', 'Setting zero goals to avoid accountability', 'Changing goals daily without context'],
                    'correct_answer' => 'Collaborative definition of ambitious, measurable key results aligned with company strategy and team capabilities',
                ],
                [
                    'question_text' => 'How does a leader ensure equitable distribution of high-visibility projects versus glue work (documentation, tech debt)?',
                    'options' => ['Assigning all high-visibility work to vocal members and all glue work to quiet members', 'Tracking task allocation transparently and rotating maintenance, on-call, and high-visibility responsibilities across all members', 'Ignoring glue work completely', 'Only rewarding members who write new features'],
                    'correct_answer' => 'Tracking task allocation transparently and rotating maintenance, on-call, and high-visibility responsibilities across all members',
                ],
                [
                    'question_text' => 'When onboarding a new manager into an existing team, what should they do in their first 30 days?',
                    'options' => ['Overturn every existing process on Day 1 without understanding context', 'Listen, conduct 1-on-1s, observe existing workflows, build trust, and identify friction points before introducing changes', 'Refuse to meet with the team', 'Criticize the previous management publicly'],
                    'correct_answer' => 'Listen, conduct 1-on-1s, observe existing workflows, build trust, and identify friction points before introducing changes',
                ],
                [
                    'question_text' => 'What is the core principle of situational leadership?',
                    'options' => ['Treating every person and situation identically at all times', 'Adapting your leadership style (directing, coaching, supporting, delegating) based on the individual competence and commitment level for the specific task', 'Changing your personality depending on who is watching', 'Avoiding any leadership responsibilities'],
                    'correct_answer' => 'Adapting your leadership style (directing, coaching, supporting, delegating) based on the individual competence and commitment level for the specific task',
                ],
            ],

            'adaptability' => [
                [
                    'question_text' => 'A project requirement changes late. What should you do?',
                    'options' => ['Reject all changes', 'Assess impact and adjust the plan with the team', 'Ignore the update', 'Start over immediately'],
                    'correct_answer' => 'Assess impact and adjust the plan with the team',
                ],
                [
                    'question_text' => 'You are asked to use a tool you have not used before. What is the best response?',
                    'options' => ['Refuse the task', 'Learn the basics and ask targeted questions', 'Pretend you know it', 'Delay without action'],
                    'correct_answer' => 'Learn the basics and ask targeted questions',
                ],
                [
                    'question_text' => 'A planned solution no longer fits the situation. What should you do?',
                    'options' => ['Keep it anyway', 'Reevaluate and choose a better approach', 'Stop communicating', 'Blame the change'],
                    'correct_answer' => 'Reevaluate and choose a better approach',
                ],
                [
                    'question_text' => 'How should you react to constructive feedback after a process change?',
                    'options' => ['Ignore it', 'Use it to improve your approach', 'Take it personally', 'Avoid future feedback'],
                    'correct_answer' => 'Use it to improve your approach',
                ],
                [
                    'question_text' => 'A teammate leaves and responsibilities shift. What is the best action?',
                    'options' => ['Wait for problems', 'Clarify ownership and update priorities', 'Refuse any change', 'Hide missing work'],
                    'correct_answer' => 'Clarify ownership and update priorities',
                ],
                [
                    'question_text' => 'A deadline moves earlier than expected. What should you do?',
                    'options' => ['Panic silently', 'Focus on essential scope and communicate tradeoffs', 'Ignore the deadline', 'Add more features'],
                    'correct_answer' => 'Focus on essential scope and communicate tradeoffs',
                ],
                [
                    'question_text' => 'Your company decides to migrate from an on-premise infrastructure to Cloud services. How do you respond?',
                    'options' => ['Resist the change and refuse to learn Cloud tools', 'Embrace the opportunity to learn Cloud paradigms, attend training, and support the migration', 'Complain constantly to peers', 'Delete internal documentation in protest'],
                    'correct_answer' => 'Embrace the opportunity to learn Cloud paradigms, attend training, and support the migration',
                ],
                [
                    'question_text' => 'A sudden market shift requires pivoting an application feature mid-sprint. What is the most adaptive mindset?',
                    'options' => ['Anger over wasted work and refusal to pivot', 'Recognizing that business agility requires pivoting, salvaging reusable components, and embracing the new direction', 'Abandoning the company', 'Continuing to build the old feature secretly'],
                    'correct_answer' => 'Recognizing that business agility requires pivoting, salvaging reusable components, and embracing the new direction',
                ],
                [
                    'question_text' => 'You transition from working in an office to a fully remote team across multiple timezones. What adjustment is critical?',
                    'options' => ['Relying strictly on synchronous calls at all hours', 'Strengthening asynchronous written documentation, transparent status updates, and disciplined self-scheduling', 'Working without communicating with anyone', 'Ignoring calendar invitations'],
                    'correct_answer' => 'Strengthening asynchronous written documentation, transparent status updates, and disciplined self-scheduling',
                ],
                [
                    'question_text' => 'A customer segment requests a workflow very different from your original product assumptions. How do you respond?',
                    'options' => ['Tell the customer they are wrong and dismiss their use case', 'Analyze user feedback, validate whether the workflow represents a broader market opportunity, and adapt design accordingly', 'Delete the product completely', 'Argue on social media'],
                    'correct_answer' => 'Analyze user feedback, validate whether the workflow represents a broader market opportunity, and adapt design accordingly',
                ],
                [
                    'question_text' => 'An automated deployment framework replaces manual deployment scripts you wrote. How do you react?',
                    'options' => ['Sabotage the automated framework to keep your scripts relevant', 'Welcome the efficiency improvement, master the new framework, and focus on higher-value engineering tasks', 'Refuse to use CI/CD', 'File complaints against DevOps'],
                    'correct_answer' => 'Welcome the efficiency improvement, master the new framework, and focus on higher-value engineering tasks',
                ],
                [
                    'question_text' => 'When unexpected technical constraints emerge that invalidate an initial design, what is the best practice?',
                    'options' => ['Force the invalid design anyway and deal with failure later', 'Convene the team, present the new constraints objectively, and brainstorm viable architectural alternatives', 'Hide the constraints from leadership', 'Stop working until someone else solves it'],
                    'correct_answer' => 'Convene the team, present the new constraints objectively, and brainstorm viable architectural alternatives',
                ],
                [
                    'question_text' => 'You are assigned to a cross-functional project using a programming language you haven\'t used in years. How do you approach it?',
                    'options' => ['Refuse the assignment out of discomfort', 'Review modern syntax updates and standard libraries, write sample tests, and ask teammates for idiomatic code reviews', 'Copy-paste code blindly from old tutorials', 'Demand the project be rewritten in your favorite language'],
                    'correct_answer' => 'Review modern syntax updates and standard libraries, write sample tests, and ask teammates for idiomatic code reviews',
                ],
                [
                    'question_text' => 'A regulatory compliance change (such as new data residency laws) impacts your database schema. How do you adapt?',
                    'options' => ['Ignore the regulations until the company is fined', 'Collaborate with legal and data engineering to design compliant storage architectures and migration plans', 'Protest that regulations are annoying', 'Store data in unencrypted text files'],
                    'correct_answer' => 'Collaborate with legal and data engineering to design compliant storage architectures and migration plans',
                ],
                [
                    'question_text' => 'During an agile transformation, the team switches from Scrum to Kanban. How should you adapt your daily routine?',
                    'options' => ['Refuse to use the Kanban board', 'Focus on continuous flow, limiting work in progress (WIP), and swarming on blockers rather than sprint batching', 'Stop estimating tasks or writing updates', 'Complain about the lack of sprint deadlines'],
                    'correct_answer' => 'Focus on continuous flow, limiting work in progress (WIP), and swarming on blockers rather than sprint batching',
                ],
                [
                    'question_text' => 'Your primary team project is placed on hold due to budget realignment, and you are reassigned to another squad. What is the most professional response?',
                    'options' => ['Disengage and do the bare minimum work', 'Approach the new squad with enthusiasm, learn their domain quickly, and apply your skills to add immediate value', 'Refuse to attend the new squad standups', 'Resign in anger without notice'],
                    'correct_answer' => 'Approach the new squad with enthusiasm, learn their domain quickly, and apply your skills to add immediate value',
                ],
                [
                    'question_text' => 'A team member introduces an AI coding assistant to the development workflow. How do you assess it?',
                    'options' => ['Ban it outright without exploration', 'Experiment with its capabilities, evaluate accuracy, establish security guidelines against leaking proprietary code, and leverage it for boilerplate efficiency', 'Rely on it 100% without verifying generated code', 'Claim AI will replace all humans tomorrow'],
                    'correct_answer' => 'Experiment with its capabilities, evaluate accuracy, establish security guidelines against leaking proprietary code, and leverage it for boilerplate efficiency',
                ],
                [
                    'question_text' => 'How does maintaining a "growth mindset" enhance personal adaptability in technology careers?',
                    'options' => ['It encourages viewing challenges and changes as opportunities to develop new competencies rather than threats to your ego', 'It guarantees you will never make mistakes', 'It eliminates the need for formal qualifications', 'It makes you agree with every management decision'],
                    'correct_answer' => 'It encourages viewing challenges and changes as opportunities to develop new competencies rather than threats to your ego',
                ],
                [
                    'question_text' => 'An enterprise client requires strict accessibility compliance (WCAG 2.1 AA) for an application never designed for it. How do you adapt?',
                    'options' => ['Argue that accessibility is not important', 'Audit current shortfalls, integrate automated a11y testing tools, and refactor semantic HTML, ARIA labels, and color contrast systematically', 'Tell the client to use a screen magnifier', 'Hide the client tickets'],
                    'correct_answer' => 'Audit current shortfalls, integrate automated a11y testing tools, and refactor semantic HTML, ARIA labels, and color contrast systematically',
                ],
                [
                    'question_text' => 'What is the most effective reaction when your preferred architecture proposal is outvoted by team consensus?',
                    'options' => ['Hold a grudge and refuse to write code for the project', 'Commit fully to the chosen architecture and help execute it with high quality and diligence', 'Secretly build your own proposal in the branch', 'Complain to executives behind the team back'],
                    'correct_answer' => 'Commit fully to the chosen architecture and help execute it with high quality and diligence',
                ],
                [
                    'question_text' => 'How do you handle ambiguous project scopes where client requirements evolve on a weekly basis?',
                    'options' => ['Demand absolute fixed specs before writing any code', 'Adopt iterative short feedback cycles, build modular testable components, and validate prototypes frequently with stakeholders', 'Build massive monolithic systems that cannot be changed', 'Abandon the client project'],
                    'correct_answer' => 'Adopt iterative short feedback cycles, build modular testable components, and validate prototypes frequently with stakeholders',
                ],
                [
                    'question_text' => 'A key software vendor increases licensing fees five-fold, prompting an immediate switch to open source alternatives. What do you do?',
                    'options' => ['Panic and state the company will shut down', 'Conduct a rapid evaluation matrix of open-source alternatives, build a migration roadmap, and execute the switch with test suites', 'Pay the fee from personal savings', 'Refuse to participate in the migration'],
                    'correct_answer' => 'Conduct a rapid evaluation matrix of open-source alternatives, build a migration roadmap, and execute the switch with test suites',
                ],
                [
                    'question_text' => 'When working in an unfamiliar codebase, how do you quickly adapt and build momentum?',
                    'options' => ['Rewrite the entire codebase in your own style', 'Read documentation, run the test suite, trace core user journeys with a debugger, and start with small, well-defined bug fixes', 'Guess how the system works without testing', 'Avoid touching anything out of fear of breaking things'],
                    'correct_answer' => 'Read documentation, run the test suite, trace core user journeys with a debugger, and start with small, well-defined bug fixes',
                ],
                [
                    'question_text' => 'Your company implements strict code review policies requiring two senior approvals before merging. How do you adapt your workflow?',
                    'options' => ['Complain that code reviews slow you down and merge directly to main', 'Break pull requests into smaller, easily reviewable increments with descriptive summaries and automated test passes', 'Stop writing code so you never have to make pull requests', 'Argue on every review comment'],
                    'correct_answer' => 'Break pull requests into smaller, easily reviewable increments with descriptive summaries and automated test passes',
                ],
                [
                    'question_text' => 'Why is cognitive flexibility essential for software engineers throughout their careers?',
                    'options' => ['Because technologies, frameworks, and business paradigms evolve constantly, requiring lifelong unlearning and relearning', 'Because it allows engineers to skip automated testing', 'Because it ensures salaries never change', 'Because it makes code compile twice as fast'],
                    'correct_answer' => 'Because technologies, frameworks, and business paradigms evolve constantly, requiring lifelong unlearning and relearning',
                ],
            ],
        ];
    }

    /**
     * Dynamically generates high-quality, professional situational questions for any custom category.
     */
    public static function generateDynamicCategoryBank(string $category, int $count = 30): array
    {
        $cat = ucfirst(trim($category));
        $lowerCat = strtolower($cat);

        $templates = [
            [
                'question_text' => "What is the most disciplined first response when an unexpected roadblock occurs in {$lowerCat}?",
                'options' => [
                    "Isolate the root cause, review diagnostic evidence, and consult project guidelines",
                    "Change settings randomly until something works",
                    "Ignore the issue and hope it resolves itself",
                    "Blame adjacent team members without evidence",
                ],
                'correct_answer' => "Isolate the root cause, review diagnostic evidence, and consult project guidelines",
            ],
            [
                'question_text' => "How can a professional demonstrate high proficiency in {$lowerCat} during high-pressure deadlines?",
                'options' => [
                    "Maintain clear status updates, prioritize core deliverables, and uphold quality standards",
                    "Bypass all quality checks and testing",
                    "Stop communicating with teammates",
                    "Demand that others finish your tasks",
                ],
                'correct_answer' => "Maintain clear status updates, prioritize core deliverables, and uphold quality standards",
            ],
            [
                'question_text' => "A stakeholder provides ambiguous requirements regarding {$lowerCat}. What is the best step?",
                'options' => [
                    "Ask targeted clarifying questions and confirm assumptions in writing",
                    "Guess what the stakeholder meant without asking",
                    "Delay the task indefinitely without notification",
                    "Build an unrelated feature instead",
                ],
                'correct_answer' => "Ask targeted clarifying questions and confirm assumptions in writing",
            ],
            [
                'question_text' => "What is the recommended practice for documenting complex decisions in {$lowerCat}?",
                'options' => [
                    "Publish clear summaries with rationale and trade-offs in shared team documentation",
                    "Keep all details in personal unshared notes",
                    "Rely exclusively on verbal conversations that are never recorded",
                    "Never document anything to stay flexible",
                ],
                'correct_answer' => "Publish clear summaries with rationale and trade-offs in shared team documentation",
            ],
            [
                'question_text' => "How should a candidate handle constructive peer review feedback related to {$lowerCat}?",
                'options' => [
                    "Listen attentively, evaluate technical merit objectively, and implement agreed improvements",
                    "Reject all feedback defensively",
                    "Argue personally with the reviewer",
                    "Ignore the feedback and proceed without changes",
                ],
                'correct_answer' => "Listen attentively, evaluate technical merit objectively, and implement agreed improvements",
            ],
            [
                'question_text' => "When collaborating across squads on {$lowerCat}, how do you prevent handoff misunderstandings?",
                'options' => [
                    "Establish clear interfaces, shared definitions of done, and regular alignment checkpoints",
                    "Assume the other squad knows your internal processes",
                    "Avoid meeting until release day",
                    "Communicate exclusively through informal unmonitored channels",
                ],
                'correct_answer' => "Establish clear interfaces, shared definitions of done, and regular alignment checkpoints",
            ],
            [
                'question_text' => "A junior colleague asks for guidance in mastering {$lowerCat}. What is the best coaching approach?",
                'options' => [
                    "Share foundational resources, pair on realistic tasks, and encourage independent problem solving",
                    "Tell them to figure it out alone",
                    "Do their work for them completely",
                    "Criticize their lack of prior knowledge",
                ],
                'correct_answer' => "Share foundational resources, pair on realistic tasks, and encourage independent problem solving",
            ],
            [
                'question_text' => "What trade-off must be managed when accelerating delivery in {$lowerCat}?",
                'options' => [
                    "Balancing short-term speed against technical debt, maintainability, and regression risk",
                    "Eliminating automated tests permanently",
                    "Cutting team salaries",
                    "Ignoring end-user feedback entirely",
                ],
                'correct_answer' => "Balancing short-term speed against technical debt, maintainability, and regression risk",
            ],
            [
                'question_text' => "How do you evaluate whether a new tool or framework should be adopted for {$lowerCat}?",
                'options' => [
                    "Evaluate community stability, security posture, team learning curve, and measurable business ROI",
                    "Adopt it immediately because it is trending on social media",
                    "Never evaluate new tools under any circumstance",
                    "Choose whichever tool has the flashiest website",
                ],
                'correct_answer' => "Evaluate community stability, security posture, team learning curve, and measurable business ROI",
                ],
            [
                'question_text' => "When an emergency failure occurs in {$lowerCat}, what should be the immediate priority?",
                'options' => [
                    "Contain the blast radius, restore baseline service, and preserve error logs for post-mortem analysis",
                    "Assign personal blame in public channels",
                    "Delete all error monitoring dashboards",
                    "Wait for customer complaints to subside",
                ],
                'correct_answer' => "Contain the blast radius, restore baseline service, and preserve error logs for post-mortem analysis",
            ],
            [
                'question_text' => "How should technical debt in {$lowerCat} be tracked and remediated?",
                'options' => [
                    "Catalog items with estimated business impact and dedicate regular sprint capacity to paying them down",
                    "Hide technical debt from project managers",
                    "Ignore it until catastrophic failure occurs",
                    "Halt all company operations for a full year of refactoring",
                ],
                'correct_answer' => "Catalog items with estimated business impact and dedicate regular sprint capacity to paying them down",
            ],
            [
                'question_text' => "What is the primary indicator of high reliability in {$lowerCat} operations?",
                'options' => [
                    "Repeatable automated validation, comprehensive observability, and low defect escape rates",
                    "Relying entirely on manual human memory",
                    "Zero changes ever made to production systems",
                    "A complete absence of monitoring alerts",
                ],
                'correct_answer' => "Repeatable automated validation, comprehensive observability, and low defect escape rates",
            ],
            [
                'question_text' => "How should you approach continuous improvement in {$lowerCat} workflows?",
                'options' => [
                    "Gather telemetry, solicit peer feedback in retrospectives, and implement iterative enhancements",
                    "Assume current workflows are permanently optimal",
                    "Change company processes randomly every week",
                    "Prohibit team members from suggesting improvements",
                ],
                'correct_answer' => "Gather telemetry, solicit peer feedback in retrospectives, and implement iterative enhancements",
            ],
            [
                'question_text' => "When presenting deliverables in {$lowerCat} to executive leadership, what is the best focus?",
                'options' => [
                    "Business value, risk mitigation, operational efficiency, and user satisfaction",
                    "Obscure technical acronyms without context",
                    "Personal grievances against colleagues",
                    "Irrelevant low-level server logs",
                ],
                'correct_answer' => "Business value, risk mitigation, operational efficiency, and user satisfaction",
            ],
            [
                'question_text' => "A project pivot changes the direction of {$lowerCat}. What is the most adaptive professional attitude?",
                'options' => [
                    "Align with business drivers, salvage reusable components, and support the new roadmap enthusiastically",
                    "Refuse to work on the updated goals",
                    "Sabotage the new direction secretly",
                    "Complain incessantly about wasted previous effort",
                ],
                'correct_answer' => "Align with business drivers, salvage reusable components, and support the new roadmap enthusiastically",
            ],
        ];

        $results = [];
        $templateCount = count($templates);

        for ($i = 0; $i < $count; $i++) {
            $base = $templates[$i % $templateCount];
            $suffix = $i >= $templateCount ? " (Scenario " . ($i + 1) . ")" : "";

            $results[] = [
                'question_text'  => $base['question_text'] . $suffix,
                'options'        => $base['options'],
                'correct_answer' => $base['correct_answer'],
            ];
        }

        return $results;
    }
}
