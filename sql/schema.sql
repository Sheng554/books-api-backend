USE books_api;

INSERT INTO users (name, email, password_hash, role) VALUES
 ('Demo Admin', 'admin@books.test', '$2y$10$7QVu21iYzcGZVRMIDUOVZObXsPh/MKyqNr7Zj3pM0N9XbuejQW8sC', 'admin'),
 ('Demo Member', 'member@books.test', '$2y$10$7QVu21iYzcGZVRMIDUOVZObXsPh/MKyqNr7Zj3pM0N9XbuejQW8sC', 'member');