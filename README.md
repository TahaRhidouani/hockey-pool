# Hockey Pool

### Main features:

- Create games with up to 24 friends and pick custom game codes
- Pick up to 16 players for your fantasy team
- Watch your stats update automatically, event showing you if your players are injured or playing tonight

<br />

**Create games with up to 24 friends** ![new game](./images/screenshot_1.jpg)

**Your picks are saved in the cloud, where you can access them anytime** ![load game](./images/screenshot_2.jpg)

**See all your stats and how you compare to your friends** ![see stats](./images/screenshot_3.jpg)

## Run

Every push to `main` builds `ghcr.io/taharhidouani/hockey-pool` (tags `main` and `sha-<commit>`) on GitHub Actions. The image serves the site with FrankenPHP on port 8080 and answers `GET /healthz`.

```sh
docker build -t hockey-pool .
docker run --rm -p 8080:8080 -v hockey-pool-data:/data hockey-pool
```

Games and sessions are written to `/data` (change with `DATA_DIR`), so keep it on a volume.
