# Mayhem roadmap

Docs in this folder:
- `system-guide.md` - what every feature does and how the code behind it works. Start here.
- `phone-app.md` - the Android app: Tailscale, account keys, installing the APK, how it works.
- `ai-coach-setup.md`, `google-calendar-setup.md` - setting up the two optional integrations.

## Direction (10 Dec 2026)

**The arena game is scrapped.** Mayhem is a Solo Leveling style, gamified **gym tracker and
lifestyle habit tracker**: the System gives you quests, you train and keep your habits, your
skills level up. Everything from here makes that loop better: more to track, less friction to
log it, and better feedback on how you are doing.

The old game (Tekken-style fighter, Open Field, Shadow Knight) is kept on the `arena` branch as
a record. It is not merged back.

## Built
- Quests with E-S tiers, XP and ranks; nine OSRS-style skills; achievements.
- Gym: exercises per day type, starter plans, records, the physique figure.
- Nutrition: foods, meal presets, daily kcal and protein goals, diet streak.
- Calendar with the day journal and two-way Google Calendar sync.
- Briefcase, AI quest coach (Gemini), Hunter banner and Today brief.
- Android app (Capacitor + Tailscale, account keys, update notice).
- **10 Dec: habits** (daily / some weekdays, counters with units, streaks, heatmap, skill XP,
  five streak achievements; on the dashboard, calendar and day journal).
- **10 Dec: body tracking** (weight with a smoothed trend, goal weight, measurements; Gym -> Body).

## Next candidates (pick in any order)
- **Workout sessions**: log sets live (weight x reps per set), a rest timer, then per-exercise
  progress charts and estimated 1RM.
- **Weekly System report**: every Monday a summary of quests, training, habits, diet and weight,
  with the week's best and worst.
- **Penalty quests**: missing a habit or a planned workout spawns a short penalty quest instead
  of taking XP away ("The System has noticed your absence").
- **Streak freeze**: earned by long streaks, spent automatically on a missed day.
- **Sleep and mood** check-ins (one tap each morning), shown against training and habits.
- **Dashboard declutter**: the achievements list is long; collapse it to the next few.
- **Export / backup** (JSON), PWA install for the browser, per-user timezones.
- **Deployment** decision, needed before the Briefcase holds real finances.

## Open items
- Google Calendar sync: first real test pending (needs his Google account as a test user).
- Hunter banner: restyle when Morrison's design arrives; skill radar still to add.

## Decisions
- AI coach: free provider first (Gemini free tier), sees all app data except Google Calendar.
- Skills: the nine are approved; more can be added later.
- Punishment: penalty quests, never XP loss.
