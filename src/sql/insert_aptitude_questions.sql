USE hr_management;

INSERT INTO aptitude_questions (question, options, correct_answer, question_type) VALUES 
('What is the capital of France?', '["A) London", "B) Paris", "C) Berlin", "D) Madrid"]', 'B', 'non_technical'),
('What is 2 + 2?', '["A) 3", "B) 4", "C) 5", "D) 6"]', 'B', 'non_technical'),
('What is the largest planet in our solar system?', '["A) Earth", "B) Mars", "C) Jupiter", "D) Saturn"]', 'C', 'non_technical'),
('What is the main function of a CPU?', '["A) Store data", "B) Process data", "C) Display data", "D) Input data"]', 'B', 'technical'),
('What does HTML stand for?', '["A) Hyper Text Markup Language", "B) High Tech Modern Language", "C) Hyper Transfer Markup Language", "D) High Text Modern Language"]', 'A', 'technical'),
('What is a variable in programming?', '["A) A fixed value", "B) A container for storing data", "C) A type of function", "D) A programming language"]', 'B', 'technical'),
('What are your strengths and weaknesses?', '["I''m detail-oriented but sometimes overthink", "I''m perfect", "I''m lazy", "I don''t care"]', 'A', 'non_technical'),
('How do you prioritize tasks under deadlines?', '["Use Eisenhower Matrix", "Panic", "Ignore deadlines", "Work randomly"]', 'B', 'non_technical'),
('What is the best way to boost Instagram engagement?', '["Post Stories/Reels", "Buy followers", "Avoid hashtags", "Post once a month"]', 'C', 'non_technical'),
('What are the key metrics to track in a marketing campaign?', '["Reach, CTR, conversions", "Follower count only", "Random likes", "Ignore analytics"]', 'D', 'non_technical'),
('How should you handle negative comments on social media?', '["Respond politely and resolve", "Delete comments", "Argue with users", "Ignore"]', 'A', 'non_technical'),
('What is the best tool for scheduling social media posts?', '["Hootsuite", "Microsoft Paint", "Notepad", "Ignore scheduling"]', 'B', 'non_technical'),
('How should content differ between LinkedIn and TikTok?', '["Professional vs. casual", "Same content for both", "Only text posts", "No strategy"]', 'C', 'non_technical'),
('How do you stay organized at work?', '["Use to-do lists and calendars", "Multitask constantly", "Work randomly", "Avoid planning"]', 'D', 'non_technical'),
('How would you approach a difficult colleague?', '["Communicate calmly and seek common ground", "Avoid them completely", "Publicly criticize them", "Escalate without discussion"]', 'A', 'non_technical'),
('How do you ensure clear communication in remote teams?', '["Use video calls and written summaries", "Assume everyone knows tasks", "Avoid documentation", "Rarely update others"]', 'B', 'non_technical'),
('What is your biggest achievement outside of work?', '["Volunteering/leadership in a community project", "Never achieved anything", "Won a gaming tournament", "Avoid sharing"]', 'C', 'non_technical'),
('Why should we hire you?', '["Highlight skills and cultural fit", "I need a job", "I don''t know", "Criticize previous employers"]', 'D', 'non_technical'),
('What is the role of hashtags in Twitter/X marketing?', '["Increase discoverability", "Reduce engagement", "Spam followers", "No impact"]', 'A', 'non_technical'),
('How do you measure ROI for influencer collaborations?', '["Track conversions, engagement, and sales", "Ignore metrics", "Focus only on follower count", "Assume ROI is always 100%"]', 'B', 'non_technical'),
('What is the best type of content for Facebook?', '["Videos and infographics", "Long essays with no visuals", "Random memes", "Avoid posting"]', 'C', 'non_technical'),
('How do you leverage user-generated content?', '["Repost customer reviews/photos", "Ignore customers", "Delete user posts", "Never credit creators"]', 'D', 'non_technical'),
('What is a major challenge in social media marketing today?', '["Algorithm changes", "Too few platforms", "Lack of content ideas", "No competition"]', 'A', 'non_technical');

-- Update existing questions with varied correct answers
UPDATE aptitude_questions SET correct_answer = 'B' WHERE question = 'What is the main function of a CPU?';
UPDATE aptitude_questions SET correct_answer = 'A' WHERE question = 'What does HTML stand for?';
UPDATE aptitude_questions SET correct_answer = 'B' WHERE question = 'What is a variable in programming?';
UPDATE aptitude_questions SET correct_answer = 'C' WHERE question = 'How do you prioritize tasks under deadlines?';
UPDATE aptitude_questions SET correct_answer = 'D' WHERE question = 'What is the best way to boost Instagram engagement?';
UPDATE aptitude_questions SET correct_answer = 'B' WHERE question = 'What are the key metrics to track in a marketing campaign?';
UPDATE aptitude_questions SET correct_answer = 'A' WHERE question = 'How should you handle negative comments on social media?';
UPDATE aptitude_questions SET correct_answer = 'C' WHERE question = 'What is the best tool for scheduling social media posts?';
UPDATE aptitude_questions SET correct_answer = 'B' WHERE question = 'How should content differ between LinkedIn and TikTok?';
UPDATE aptitude_questions SET correct_answer = 'D' WHERE question = 'How do you stay organized at work?';
UPDATE aptitude_questions SET correct_answer = 'A' WHERE question = 'How would you approach a difficult colleague?';
UPDATE aptitude_questions SET correct_answer = 'C' WHERE question = 'How do you ensure clear communication in remote teams?';
UPDATE aptitude_questions SET correct_answer = 'B' WHERE question = 'What is your biggest achievement outside of work?';
UPDATE aptitude_questions SET correct_answer = 'D' WHERE question = 'Why should we hire you?';
UPDATE aptitude_questions SET correct_answer = 'A' WHERE question = 'What is the role of hashtags in Twitter/X marketing?';
UPDATE aptitude_questions SET correct_answer = 'C' WHERE question = 'How do you measure ROI for influencer collaborations?';
UPDATE aptitude_questions SET correct_answer = 'B' WHERE question = 'What is the best type of content for Facebook?';
UPDATE aptitude_questions SET correct_answer = 'D' WHERE question = 'How do you leverage user-generated content?';
UPDATE aptitude_questions SET correct_answer = 'A' WHERE question = 'What is a major challenge in social media marketing today?'; 