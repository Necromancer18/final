import tkinter as tk
import random

WIDTH = 900
HEIGHT = 650


class SpaceShooter:
    def __init__(self, root):
        self.root = root
        self.root.title("Space Assault")
        self.canvas = tk.Canvas(root, width=WIDTH, height=HEIGHT, bg="black")
        self.canvas.pack()

        self.menu_button = None
        self.game_running = False

        root.bind("<a>", self.move_left)
        root.bind("<d>", self.move_right)

        self.show_menu()

    # ---------------- MENU ----------------
    def show_menu(self):
        self.game_running = False
        self.canvas.delete("all")

        if self.menu_button:
            self.menu_button.destroy()

        self.canvas.create_text(
            WIDTH // 2, HEIGHT // 2 - 120,
            text="SPACE ASSAULT",
            fill="white",
            font=("Arial", 50, "bold")
        )

        self.menu_button = tk.Button(
            self.root,
            text="Start Game",
            font=("Arial", 20),
            command=self.start_game
        )
        self.menu_button.place(x=WIDTH // 2 - 90, y=HEIGHT // 2)

    # ---------------- INIT GAME ----------------
    def init_game(self):
        self.score = 0
        self.level = 1
        self.lives = 5
        self.game_running = True

        self.enemy_hp_base = 15
        self.enemy_fire_rate = 80

        self.bullets = []
        self.enemy_bullets = []
        self.enemies = []

    # ---------------- START GAME ----------------
    def start_game(self):
        if self.menu_button:
            self.menu_button.destroy()
            self.menu_button = None

        self.canvas.delete("all")
        self.init_game()
        self.create_background()
        self.create_ui()
        self.create_player()
        self.spawn_wave()
        self.auto_shoot()
        self.update()

    # ---------------- BACKGROUND ----------------
    def create_background(self):
        for _ in range(200):
            x = random.randint(0, WIDTH)
            y = random.randint(0, HEIGHT)
            self.canvas.create_oval(x, y, x + 1, y + 1, fill="white")

    # ---------------- UI ----------------
    def create_ui(self):
        self.score_label = tk.Label(text="Score: 0", fg="white", bg="black")
        self.level_label = tk.Label(text="Level: 1", fg="white", bg="black")
        self.lives_label = tk.Label(text="Lives: 5", fg="white", bg="black")

        self.score_label.place(x=10, y=10)
        self.level_label.place(x=10, y=30)
        self.lives_label.place(x=10, y=50)

    # ---------------- PLAYER ----------------
    def create_player(self):
        x, y = WIDTH // 2, HEIGHT - 70

        body = self.canvas.create_polygon(
            x, y - 30, x - 25, y + 20, x + 25, y + 20,
            fill="#00aaff", outline="cyan", width=2
        )
        left_wing = self.canvas.create_polygon(
            x - 25, y - 10, x - 40, y + 10, x - 25, y + 15,
            fill="#0088cc"
        )
        right_wing = self.canvas.create_polygon(
            x + 25, y - 10, x + 40, y + 10, x + 25, y + 15,
            fill="#0088cc"
        )
        cockpit = self.canvas.create_oval(
            x - 8, y - 25, x + 8, y - 15, fill="lightblue"
        )
        engine = self.canvas.create_rectangle(
            x - 6, y + 20, x + 6, y + 35, fill="orange"
        )

        self.player = [body, left_wing, right_wing, cockpit, engine]

    # ---------------- ENEMIES ----------------
    def spawn_wave(self):
        count = 20 + self.level * 10

        for _ in range(count):
            x = random.randint(40, WIDTH - 40)
            y = random.randint(-300, -40)

            ship = self.canvas.create_polygon(
                x, y, x - 15, y + 25, x + 15, y + 25,
                fill=random.choice(["orange", "red", "purple"])
            )

            self.enemies.append({
                "id": ship,
                "hp": self.enemy_hp_base,
                "dx": random.uniform(-1.5, 1.5),
                "dy": random.uniform(0.6, 1.6) + self.level * 0.1,
                "cooldown": random.randint(30, self.enemy_fire_rate)
            })

    # ---------------- SHOOTING ----------------
    def auto_shoot(self):
        if not self.game_running:
            return

        x1, y1, x2, _ = self.canvas.bbox(self.player[0])
        x = (x1 + x2) // 2
        bullet = self.canvas.create_rectangle(x - 3, y1 - 12, x + 3, y1, fill="yellow")
        self.bullets.append(bullet)

        self.root.after(max(150 - self.level * 5, 60), self.auto_shoot)

    def enemy_fire(self, e):
        x1, y1, x2, y2 = self.canvas.bbox(e["id"])
        b = self.canvas.create_rectangle((x1 + x2) // 2 - 2, y2,
                                         (x1 + x2) // 2 + 2, y2 + 10,
                                         fill="lime")
        self.enemy_bullets.append(b)

    # ---------------- UPDATE ----------------
    def update(self):
        if not self.game_running:
            return

        for b in self.bullets[:]:
            self.canvas.move(b, 0, -10)
            for e in self.enemies[:]:
                if self.hit(b, e["id"]):
                    self.canvas.delete(b)
                    self.bullets.remove(b)
                    e["hp"] -= 10
                    if e["hp"] <= 0:
                        self.explode(e["id"])
                        self.canvas.delete(e["id"])
                        self.enemies.remove(e)
                        self.score += 10
                        self.score_label.config(text=f"Score: {self.score}")
                    break

        for e in self.enemies[:]:
            self.canvas.move(e["id"], e["dx"], e["dy"])
            e["cooldown"] -= 1
            if e["cooldown"] <= 0:
                self.enemy_fire(e)
                e["cooldown"] = random.randint(30, self.enemy_fire_rate)

            if self.canvas.bbox(e["id"])[3] > HEIGHT:
                self.canvas.delete(e["id"])
                self.enemies.remove(e)
                self.lives -= 1
                self.lives_label.config(text=f"Lives: {self.lives}")

        for b in self.enemy_bullets[:]:
            self.canvas.move(b, 0, 7 + self.level)
            if self.hit(b, self.player[0]):
                self.canvas.delete(b)
                self.enemy_bullets.remove(b)
                self.lives -= 1
                self.lives_label.config(text=f"Lives: {self.lives}")

        if not self.enemies:
            self.level += 1
            self.enemy_hp_base += 5
            self.enemy_fire_rate = max(20, self.enemy_fire_rate - 5)
            self.level_label.config(text=f"Level: {self.level}")
            self.spawn_wave()

        if self.lives <= 0:
            self.game_over()
            return

        self.root.after(30, self.update)

    # ---------------- GAME OVER ----------------
    def game_over(self):
        self.game_running = False
        self.canvas.create_text(
            WIDTH // 2, HEIGHT // 2 - 50,
            text="GAME OVER",
            fill="red",
            font=("Arial", 40, "bold")
        )

        self.menu_button = tk.Button(
            self.root,
            text="Back to Menu",
            font=("Arial", 20),
            command=self.show_menu
        )
        self.menu_button.place(x=WIDTH // 2 - 90, y=HEIGHT // 2 + 20)

    # ---------------- UTIL ----------------
    def hit(self, a, b):
        ba = self.canvas.bbox(a)
        bb = self.canvas.bbox(b)
        return ba and bb and not (
            ba[2] < bb[0] or ba[0] > bb[2] or
            ba[3] < bb[1] or ba[1] > bb[3]
        )

    def explode(self, obj):
        x1, y1, x2, y2 = self.canvas.bbox(obj)
        blast = self.canvas.create_oval(
            x1 - 25, y1 - 25, x2 + 25, y2 + 25,
            outline="orange", width=3
        )
        self.root.after(200, lambda: self.canvas.delete(blast))

    # ---------------- CONTROLS ----------------
    def move_left(self, _):
        if self.game_running:
            for p in self.player:
                self.canvas.move(p, -15, 0)

    def move_right(self, _):
        if self.game_running:
            for p in self.player:
                self.canvas.move(p, 15, 0)


# ---------------- RUN ----------------
root = tk.Tk()
SpaceShooter(root)
root.mainloop()
