# Exercise Fixtures

JSON fixtures in this directory are automatically validated by `php bin/check.php` against the registered exercise types in `app/Services/Exercises/Types/`.

## Supported Formats

Each `*.json` file may use any of the following structures:

1. **Single exercise object**:
   ```json
   {
     "type": "multiple_choice",
     "prompt": "...",
     "options": ["...", "..."],
     "answer": 0,
     "explanation": "..."
   }
   ```
2. **Full lesson object**:
   ```json
   {
     "theory": { "intro": "...", "key_rules": [], "examples": [], "vocabulary": [] },
     "exercises": [ { "type": "..." } ]
   }
   ```
3. **Combined fixture** (single exercise + full lesson):
   ```json
   {
     "exercise": { "type": "..." },
     "lesson": { "theory": { ... }, "exercises": [ ... ] }
   }
   ```

When adding a new exercise type, include at least one valid fixture named `<type_key>.json`.
